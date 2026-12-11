const fs=require('fs'),vm=require('vm'),assert=require('assert/strict');
class Element{
 constructor(tag){this.tag=tag;this.children=[];this.style={};this.textContent='';this.scrollHeight=0;}
 append(...nodes){for(const n of nodes){n.parent=this;this.children.push(n);}}
 prepend(n){n.parent=this;this.children.unshift(n);}
 replaceChildren(...nodes){this.children=[];this.append(...nodes);}
 remove(){if(this.parent)this.parent.children=this.parent.children.filter(n=>n!==this);}
 setAttribute(){} get lastChild(){return this.children.at(-1);}
 find(predicate){if(predicate(this))return this;for(const child of this.children){const found=child.find(predicate);if(found)return found;}return null;}
}
(async()=>{
 const values=new Map([['mka-payments-A-cursor','10'],['mka-payments-B-cursor','20']]),listeners={},body=new Element('body');let options,forced=0,posts=0;
 const window={innerHeight:1000,alert(){},addEventListener(name,fn){listeners[name]=fn;},MkaPolling:{register(key,value){assert.equal(key,'payments');options=value;return {trigger(){forced++;return Promise.resolve();}};}}};window.top=window;
 const context={window,location:{pathname:'/admin/addons/dashboard/'},document:{body,createElement:tag=>new Element(tag)},localStorage:{getItem:key=>values.get(key)??null,setItem:(key,value)=>values.set(key,value)},setTimeout(){},URLSearchParams,fetch:async()=>{posts++;return {ok:true};}};
 vm.runInNewContext(fs.readFileSync(__dirname+'/../addons/shared/payment_notifications.js','utf8'),context);
 const reply=(user,cursor,enabled=true,events=[])=>({user_key:user,cursor,enabled,events,csrf:'fixture-csrf',duration_seconds:3});
 let url;await options.run({json:async value=>{url=value;return {};}});options.onData(reply('A',100),{shared:false});
 assert.equal(values.get('mka-payments-A-cursor'),'10','first probe must preserve existing pending cursor');
 await options.run({json:async value=>{url=value;return {};}});assert(url.endsWith('after=10'));
 options.onData(reply('A',11,true,[{id:11,name:'Fixture',amount:25}]),{shared:false});assert.equal(body.children[0].children.length,1);
 const disable=body.find(n=>n.tag==='button'&&n.textContent==='Não mostrar mais');await disable.onclick();assert.equal(posts,1);assert.equal(values.get('mka-payments-A-disabled'),'1');
 options.onData(reply('A',12,true,[{id:12,name:'Stale shared response'}]),{shared:true});assert.equal(body.children[0].children.length,0);assert.equal(values.get('mka-payments-A-disabled'),'1');
 await options.run({json:async()=>({})});options.onData(reply('A',12,false),{shared:false});
 listeners['mka-poll-scope-changed']();await options.run({json:async value=>{url=value;return {};}});assert(!url.includes('after='));
 options.onData(reply('B',500),{shared:false});assert.equal(values.get('mka-payments-B-cursor'),'20','new operator/session must not skip its pending cursor');
 assert(forced>=2);assert.equal(options.interval,60000);
 assert(![...values.values()].some(value=>String(value).includes('fixture-csrf')));
 console.log('PASS pending cursors, opt-out vs stale shared result, account/session switch, forced refresh and no persisted CSRF');
})().catch(error=>{console.error(error);process.exitCode=1;});
