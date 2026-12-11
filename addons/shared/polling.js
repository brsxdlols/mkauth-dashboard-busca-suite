(function (root) {
'use strict';
if (root.MkaPolling) return;
if(root.location&&/\/admin\/(?:login|logout)\.(?:hhvm|php)$/.test(root.location.pathname||''))return;
const jobs = new Map(), queue = [], owner = String(Date.now()) + '-' + Math.random().toString(36).slice(2);
let active = null, scope = '', channel = null, sequence = 0;
const now = () => Date.now(), jitter = ms => Math.round(ms * (.9 + Math.random() * .2));
function storage(key, value) { try { if (value === undefined) return JSON.parse(localStorage.getItem(key) || 'null'); localStorage.setItem(key, JSON.stringify(value)); } catch (_) {} return null; }
function metadataKey(job) { return 'mka-auto-v1:' + scope + ':' + job.key; }
function visible(job) { return !document.hidden || Boolean(job.options.background && job.options.background()); }
function eligible(job) { return visible(job) && (!job.options.active || job.options.active()); }
function later(job, delay, force = false) {
 clearTimeout(job.timer); if (job.stopped) return;
 job.timer = setTimeout(() => trigger(job, force), Math.max(100, delay));
}
function notify(job, data, shared) {
 if (job.stopped || !eligible(job)) return;
 job.hasData = true; job.failures = 0; job.blockedUntil = 0; job.lastSuccess = now();
 if (job.options.onData) job.options.onData(data, {shared: Boolean(shared)});
}
async function json(url, options) {
 const headers = Object.assign({'X-MKA-Automatic':'1','Accept':'application/json'}, options && options.headers);
 // Do not abort an automatic request and then launch its replacement. A client timeout
 // cannot prove that PHP released its session lock. Server admission control also
 // rejects duplicate automatic requests before native session initialization.
 const response = await fetch(url, Object.assign({credentials:'same-origin',cache:'no-store'}, options, {headers}));
 if (!response.ok) {
  const error = new Error('Automatic request unavailable'); error.status = response.status;
  error.retryAfter = Math.min(1800000, Math.max(0, Number(response.headers.get('Retry-After')) || 0) * 1000);
  throw error;
 }
 const nextScope = response.headers.get('X-MKA-Poll-Scope');
 if (nextScope && /^[a-f0-9]{64}$/.test(nextScope) && nextScope !== scope) {
  const changed = scope !== ''; scope = nextScope;
  if (changed) { for (const job of jobs.values()) job.hasData = false; root.dispatchEvent(new Event('mka-poll-scope-changed')); }
 }
 return response.json();
}
async function sharedRequest(job, work) {
 const meta = scope && job.options.share !== false ? storage(metadataKey(job)) : null;
 if (!job.force && job.hasData && meta && meta.next > now()) return {deferred: meta.next - now()};
 const run = async () => {
  const globalKey = 'mka-auto-inflight-v1';
  const lease = storage(globalKey);
  if (!navigator.locks && lease && lease.owner !== owner && lease.until > now()) return {deferred: 5000};
  storage(globalKey, {owner,until:now()+300000});
  const heartbeat = setInterval(() => storage(globalKey,{owner,until:now()+300000}),5000);
  try { return {data: await work()}; }
  finally { clearInterval(heartbeat); const current = storage(globalKey); if (current && current.owner === owner) storage(globalKey,{owner,until:0}); }
 };
 if (navigator.locks && navigator.locks.request) return navigator.locks.request('mka-auto-request-v1',{ifAvailable:true}, lock => lock ? run() : {deferred:3000});
 return run();
}
async function pump() {
 if (active || !queue.length) return;
 const job = queue.shift(); job.queued = false;
 if (job.stopped || !eligible(job)) { for(const done of job.waiters.splice(0))done(); later(job,job.interval); pump(); return; }
 active = job; job.started = now(); let delay = job.interval;
 try {
  const result = await sharedRequest(job, () => job.options.run({json,force:Boolean(job.force)}));
  if (result.deferred) delay = result.deferred;
  else {
   notify(job,result.data,false);
   const next = now()+jitter(job.interval);
   if (scope && job.options.share !== false) storage(metadataKey(job),{next});
   if (channel && scope && job.options.share !== false && JSON.stringify(result.data).length < 262144) channel.postMessage({kind:'result',key:job.key,scope,data:result.data});
   delay = next-now();
  }
 } catch (error) {
  job.failures++;
  delay = Math.max(error.retryAfter || 0, Math.min(900000, job.interval * Math.pow(2,Math.min(job.failures,5))));
  // Half-open probe only after a cooldown; manual focus never defeats the circuit.
  if (job.failures >= 3) delay = Math.max(delay,300000);
  if (error.status === 401 || error.status === 403) delay = Math.max(delay,300000);
  job.blockedUntil = now()+jitter(delay);
  if (job.options.onError) job.options.onError(error);
 } finally {
  active = null; job.force = false; job.started = 0;
  const waiters=job.waiters.splice(0); for(const done of waiters)done();
  if(job.again){const force=job.againForce;job.again=false;job.againForce=false;later(job,Math.max(100,(job.blockedUntil||0)-now()),force);}else if(!job.options.passive)later(job,Math.max(delay,(job.blockedUntil||0)-now()));
  pump();
 }
}
function trigger(job, force) {
 if(job.stopped)return Promise.resolve();
 if(force)job.force=true;
 if(job.blockedUntil>now()){later(job,job.blockedUntil-now());return Promise.resolve();}
 if(!eligible(job)){later(job,job.interval);return Promise.resolve();}
 if(active===job){if(force){job.again=true;job.againForce=true;}return new Promise(done=>job.waiters.push(done));}
 clearTimeout(job.timer);
 const promise=new Promise(done=>job.waiters.push(done));
 if(!job.queued){job.queued=true;queue.push(job);}pump();return promise;
}
function register(key,options) {
 if(jobs.has(key))return jobs.get(key).handle;
 const interval=Math.max(2000,Number(options.interval)||60000);
 const job={key,options,interval,failures:0,blockedUntil:0,waiters:[],timer:null,queued:false,force:false,again:false,againForce:false,hasData:false,stopped:false};
 job.handle={trigger:()=>trigger(job,true),stop:()=>{job.stopped=true;clearTimeout(job.timer);},setInterval:ms=>{job.interval=Math.max(2000,Number(ms)||interval);}};
 jobs.set(key,job);if(!options.passive)later(job,200+(sequence++%8)*650+Math.random()*1000);return job.handle;
}
try {
 if(root.BroadcastChannel){channel=new BroadcastChannel('mka-auto-results-v1');channel.onmessage=event=>{
  const message=event.data;if(!message||message.kind!=='result'||!scope||message.scope!==scope)return;
  const job=jobs.get(message.key);if(!job||job.options.share===false)return;
  notify(job,message.data,true);later(job,jitter(job.interval));
 };}
} catch (_) {channel=null;}
const wake=()=>{for(const job of jobs.values())if(!job.options.passive&&eligible(job))later(job,Math.max(200,(job.blockedUntil||0)-now())+Math.random()*2500);};
document.addEventListener('visibilitychange',wake);root.addEventListener('pageshow',wake);
root.MkaPolling={register,json,inspect:()=>({jobs:jobs.size,active:active?active.key:null,pendingForMs:active?now()-active.started:0,failures:Array.from(jobs.values()).map(j=>({key:j.key,failures:j.failures}))})};
root.dispatchEvent(new Event('mka-polling-ready'));
})(window);
