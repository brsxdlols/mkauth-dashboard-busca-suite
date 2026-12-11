const vm=require('node:vm'),fs=require('node:fs'),assert=require('node:assert/strict');
const source=fs.readFileSync(__dirname+'/../addons/dashboard/finance_today.js','utf8');
async function fixture(reply,status=200){
 const nodes={},events={},windowEvents={},timers=[];let requests=0;const urls=[];
 function node(){return {attrs:{},getAttribute(k){return this.attrs[k];},setAttribute(k,v){this.attrs[k]=v;},removeAttribute(k){delete this.attrs[k];},textContent:'',hidden:false,disabled:false,classList:{toggle(k,v){this[k]=v;}},addEventListener(k,f){this[k]=f;}};}
 const root=node();root.querySelector=s=>nodes[s]||(nodes[s]=node());
 const buttons=['day','week','fortnight','month'].map(value=>{const n=node();n.attrs['data-finance-period']=value;return n;});root.querySelectorAll=()=>buttons;
 const doc={hidden:false,querySelector:()=>root,addEventListener:(k,f)=>events[k]=f};
 const polling=require('./polling-client-fixture.cjs')(async(url)=>{urls.push(url);requests++;return {status,ok:status===200,json:async()=>({...reply,period:new URL(url,'https://fixture.test').searchParams.get('period')})};});
 vm.runInNewContext(source,{document:doc,window:{MkaPolling:polling.api,addEventListener(k,f){windowEvents[k]=f;}},Intl,Number,AbortController,Error,URLSearchParams,clearTimeout(){},setTimeout(f,n){timers.push(n);return n;},fetch:async(url)=>{urls.push(url);requests++;return {status,ok:status===200,json:async()=>reply};}});
 await new Promise(r=>setImmediate(r));return {nodes,root,doc,events,timers,jobs:polling.jobs,requests:()=>requests,urls,buttons,windowEvents};
}
(async()=>{
 const data={ok:true,period:'week',due_url:'/admin/titulos_receber.hhvm?datai=2026-11-01&dataf=2026-11-07',day:'2026-11-06',updated_at:'2026-11-06 13:25:20',due:{amount:'1234.56',quantity:2,overdue_quantity:1},cash:{incoming:'100.25',outgoing:'150.50',balance:'-50.25'}};
 let f=await fixture(data);assert(f.nodes['[data-finance-amount]'].textContent.includes('1.234,56'));assert(f.nodes['[data-finance-balance]'].classList['is-negative']);assert.equal(f.jobs.get('finance-week').options.interval,60000);assert(f.nodes['[data-finance-quantity]'].textContent.includes('1 em atraso'));
 assert.equal(f.requests(),1); // Hidden-page scheduling is covered by test-polling-coordinator.cjs.
 f=await fixture({...data,cash:{incoming:'100',outgoing:'0'}});assert(f.nodes['[data-finance-balance-wrap]'].hidden);
 f=await fixture({ok:false},403);assert(f.root.hidden);assert(!f.timers.includes(30000));
 f=await fixture({ok:false},503);assert(f.nodes['[data-finance-updated]'].textContent.includes('Não foi possível'));assert(!Object.values(f.nodes).some(n=>n.textContent==='R$ 0,00'));
 f=await fixture({...data,range:{start:'2026-11-01',last:'2026-11-07'}});assert(f.nodes['[data-finance-title]'].textContent.includes('semana'));assert(f.nodes['[data-finance-updated]'].textContent.includes('01/11/2026 a 07/11/2026'));assert(f.urls[0].endsWith('period=week'));assert.equal(f.buttons[1].attrs['aria-pressed'],'true');assert.equal(f.nodes['[data-finance-due]'].attrs.href,data.due_url);
 for(const index of [0,2,3]){f.buttons[index].click();await new Promise(r=>setImmediate(r));assert.equal(new URL(f.urls.at(-1),'https://fixture.test').searchParams.get('period'),['day','week','fortnight','month'][index]);assert.equal(new URL(f.urls.at(-1),'https://fixture.test').searchParams.get('refresh'),'1');}
 f.windowEvents.pageshow({persisted:true});await new Promise(r=>setImmediate(r));assert.equal(new URL(f.urls.at(-1),'https://fixture.test').searchParams.get('period'),'week');assert.equal(f.buttons[1].attrs['aria-pressed'],'true');
 f=await fixture(data);assert(f.urls[0].endsWith('period=week'));
 console.log('PASS four periods, default week on open/back, filtered native receivables link');
 console.log('PASS BRL display, negative balance, balance permission, denied access, unavailable values and centralized refresh interval');
})().catch(e=>{console.error(e);process.exitCode=1;});
