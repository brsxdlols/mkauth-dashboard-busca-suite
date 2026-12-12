const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const source=fs.readFileSync(path.join(__dirname,'../addons/shared/client_invoices.js'),'utf8');
const helpers=source.slice(source.indexOf('function money('),source.indexOf('function clearCardHighlightLater('));
const interest=source.slice(source.indexOf('async function fetchInvoiceInterest('),source.indexOf('async function openClientFinancialNote('));
function element(tag,text='') {return {tag,textContent:text,children:[],isConnected:true,classList:{add(){}},append(...items){this.children.push(...items);},replaceChildren(...items){this.children=items;},setAttribute(){}};}
const text=e=>[e.textContent,...e.children.map(text)].join(' ');
const calculation={id:7,total:'158.41',base:'155.00',fine:'3.10',interest:'0.31',days_late:2,fine_rate:2,daily_rate:0.1,rounding_adjustment:'0.00',as_of:'2026-12-12'};
function fixture(){
 const requests=[],frame={},target=element('div','Consultando…');
 const c={URLSearchParams,uuid:'client-a',child:{open:true},childFrame:frame,childController:{signal:{aborted:false}},controller:{signal:{aborted:false}},generation:3,modal:{open:true},node:element,childBody:element('body'),openChild(){},fetch(url,options){return new Promise((resolve,reject)=>requests.push({url,options,resolve,reject}));}};
 vm.runInNewContext(helpers+interest,c);return {c,target,frame,requests};
}
async function reply(request,payload,status=200){request.resolve({ok:status===200,json:async()=>payload});}
(async()=>{
 {
  const f=fixture(),promise=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);
  assert.equal(f.requests.length,1);assert(f.requests[0].url.includes('uuid=client-a&invoice=7'));assert.equal(f.requests[0].options.cache,'no-store');assert.equal(f.requests[0].options.credentials,'same-origin');assert.equal(f.requests[0].options.method,undefined);
  await reply(f.requests[0],{calculation:{...calculation,base:'999.00'}});await promise;
  assert(text(f.target).includes('158,41'));assert(!text(f.target).includes('999,00'));assert(text(f.target).includes('12/12/2026'));
 }
 for(const change of [f=>{f.c.childController.signal.aborted=true;},f=>{f.c.childFrame={};},f=>{f.c.child.open=false;},f=>{f.target.isConnected=false;}]){
  const f=fixture(),p=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);change(f);await reply(f.requests[0],{calculation});await p;assert.equal(text(f.target),'Consultando…','Stale response changed another/closed view');
 }
 {
  const f=fixture(),p=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);await reply(f.requests[0],{error:'Sem permissão'},403);await p;assert(text(f.target).includes('Indisponível'));assert(text(f.target).includes('Sem permissão'));assert(!text(f.target).includes('0,00'));
 }
 for(const total of [null,'',-1,'NaN','Infinity']){
  const f=fixture(),p=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);await reply(f.requests[0],{calculation:{...calculation,total}});await p;assert(text(f.target).includes('Indisponível'));
 }
 {
  const f=fixture(),p=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);f.requests[0].reject(Object.assign(new Error('cancelled'),{name:'AbortError'}));await p;assert.equal(text(f.target),'Consultando…');
 }
 {
  const f=fixture(),p=f.c.loadInvoiceInfoInterest({id:7},f.target,f.frame);await reply(f.requests[0],{calculation:{...calculation,total:'0.00'}});await p;assert(text(f.target).includes('0,00'));
 }
 {
  const f=fixture(),button=element('button'),p=f.c.calculateInterest({id:7,recibo:'7'},button,{});await reply(f.requests[0],{calculation});await p;assert(text(f.c.childBody).includes('158,41'));assert(text(f.c.childBody).includes('Juros/mora'));assert.equal(button.disabled,false);
 }
 {
  const f=fixture(),action=element('div'),button=element('button');button.parentNode=action;
  action.querySelector=()=>action.children.find(e=>e.className==='invoice-interest-error');
  action.append=function(e){e.remove=()=>this.children.splice(this.children.indexOf(e),1);this.children.push(e);};
  for(let attempt=0;attempt<2;attempt++){
   const p=f.c.calculateInterest({id:7},button,{});await reply(f.requests[attempt],{error:'Calculation unavailable'},503);await p;
   assert.equal(action.children.length,1,'Retries duplicated the message');assert.equal(action.children[0].className,'invoice-interest-error');
  }
  const css=fs.readFileSync(path.join(__dirname,'../addons/shared/client_invoices.css'),'utf8');
  assert.match(css,/\.invoice-interest-error\{grid-column:1\/-1;/,'Error must span the whole action grid');
 }
 console.log('PASS updated invoice value uses the shared native calculation; no writes, stale/closed view isolation, errors, zero rates and manual-calculation parity');
})().catch(error=>{console.error(error);process.exitCode=1;});
