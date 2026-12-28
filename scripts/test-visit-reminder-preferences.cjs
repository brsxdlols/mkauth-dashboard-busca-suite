// Synthetic browser fixture: no provider, native session or real visit is used.
const fs=require('fs'),path=require('path'),os=require('os'),http=require('http'),assert=require('assert/strict');
const puppeteer=require(process.env.PUPPETEER_MODULE_PATH||'puppeteer-core');
const repo=path.resolve(__dirname,'..'),source=fs.readFileSync(path.join(repo,'addons/dashboard/cfg.php'),'utf8');
const section=source.slice(source.indexOf('                <section class="cfg-card cfg-topic" id="cfg-topic-visit-reminders">'),source.indexOf('                <section class="cfg-card cfg-topic" id="cfg-topic-alerts">'));
assert(section.includes('data-visit-preferences="ticket"')&&section.includes('data-visit-preferences="installation"'));
assert(!/\bname=/.test(section),'Preferences must not enter the global Dashboard form');
const css=source.match(/<style>([\s\S]*?)<\/style>/)[1];
const endpoint='/admin/addons/busca_inteligente/visit_reminders_api.php';
let state,fail=false,denied=false,posts=[],activeReads=0,maxReads=0;
const server=http.createServer(async(req,res)=>{
 const url=new URL(req.url,'http://localhost');
 if(url.pathname.endsWith('/visit_reminder_preferences.js')){res.setHeader('Content-Type','application/javascript');return res.end(fs.readFileSync(path.join(repo,'addons/shared/visit_reminder_preferences.js')));}
 if(url.pathname===endpoint){
  res.setHeader('Content-Type','application/json');
  const reply=(code,data)=>{res.statusCode=code;res.end(JSON.stringify(data));};
  if(req.method==='GET'){
   activeReads++;maxReads=Math.max(maxReads,activeReads);await new Promise(r=>setTimeout(r,20));activeReads--;
   assert.equal(url.searchParams.get('scope'),'global');const kind=url.searchParams.get('kind');if(denied&&kind==='installation')return reply(403,{error:'Sem permissão para estes lembretes.'});
   return reply(200,{csrf:'fixture-csrf',scope:'global',configured:false,settings:state[kind]});
  }
  let body='';for await(const part of req)body+=part;const data=JSON.parse(body);posts.push(data);
  assert.equal(data.scope,'global');assert.equal(data.csrf,'fixture-csrf');assert.equal(data.action,'settings');
  if(fail){fail=false;return reply(503,{error:'Falha sintética ao salvar.'});}
  state[data.kind]={enabled:data.enabled,advance_minutes:data.advance_minutes};return reply(200,{ok:true,settings:state[data.kind]});
 }
 res.setHeader('Content-Type','text/html; charset=utf-8');res.end('<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><style>'+css+' body{margin:12px}select{max-width:100%}</style><form name="cfg_dashboard">'+section+'</form><script>window.savedEvents=0;window.addEventListener("mka-visit-reminder-settings-changed",()=>savedEvents++);</script>');
});
(async()=>{
 await new Promise(r=>server.listen(0,'127.0.0.1',r));const base='http://127.0.0.1:'+server.address().port;
 const profile=fs.mkdtempSync(path.join(os.tmpdir(),'mka-visit-preferences-'));
 const browser=await puppeteer.launch({executablePath:process.env.CONTRACT_TEST_BROWSER||(process.platform==='win32'?'C:/Program Files/Google/Chrome/Application/chrome.exe':'/usr/bin/chromium'),headless:true,userDataDir:profile,args:['--no-first-run','--disable-background-networking','--disable-extensions']});
 try{
  for(const width of [390,1440]){
   state={ticket:{enabled:true,advance_minutes:10},installation:{enabled:false,advance_minutes:5}};posts=[];denied=false;maxReads=0;
   const page=await browser.newPage();await page.setViewport({width,height:1000});await page.goto(base,{waitUntil:'networkidle0'});
   const ready=()=>page.waitForFunction(()=>!document.querySelector('#visit-ticket-enabled').disabled);
   await ready();assert.equal(maxReads,1,'Initial preference reads overlapped');
   assert.equal(await page.$eval('#visit-installation-advance',e=>e.disabled),true);
   await page.click('[data-visit-preferences="ticket"] [data-visit-apply]');await page.waitForFunction(()=>document.querySelector('[data-visit-preferences="ticket"] [role=status]').textContent.startsWith('Preferências salvas'));assert.equal(posts.at(-1).scope,'global');
   await page.select('#visit-ticket-enabled','0');await page.waitForFunction(()=>document.querySelector('[data-visit-preferences="ticket"] [role=status]').textContent.startsWith('Preferências salvas'));
   assert.equal(state.ticket.enabled,false);assert.equal(state.installation.enabled,false);assert.equal(state.installation.advance_minutes,5);
   await page.select('#visit-installation-enabled','1');await page.waitForFunction(()=>!document.querySelector('#visit-installation-advance').disabled);
   await page.select('#visit-installation-advance','0');await page.waitForFunction(()=>document.querySelector('[data-visit-preferences="installation"] [role=status]').textContent.startsWith('Preferências salvas'));
   assert.equal(state.installation.advance_minutes,0);assert.equal(posts.at(-1).kind,'installation');
   fail=true;await page.select('#visit-ticket-enabled','1');await page.waitForFunction(()=>document.querySelector('[data-visit-preferences="ticket"] [role=status]').textContent.includes('Falha sintética'));
   assert.equal(await page.$eval('#visit-ticket-enabled',e=>e.value),'0');assert.equal(state.ticket.enabled,false);
   await page.reload({waitUntil:'networkidle0'});await ready();assert.equal(await page.$eval('#visit-installation-advance',e=>e.value),'0');
   denied=true;await page.reload({waitUntil:'networkidle0'});await ready();
   assert.equal(await page.$eval('#visit-installation-enabled',e=>e.disabled),true);
   assert((await page.$eval('[data-visit-preferences="installation"] [role=status]',e=>e.textContent)).includes('Sem permissão'));
   assert(await page.evaluate(()=>document.documentElement.scrollWidth<=innerWidth),'Settings overflow viewport');
   console.log('PASS',width,'global settings, CSRF, persistence, failed-save rollback, permissions and sequential reads');await page.close();
  }
 }finally{
  await browser.close();server.close();
  assert.equal(path.dirname(path.resolve(profile)),path.resolve(os.tmpdir()));
  fs.rmSync(profile,{recursive:true,force:true,maxRetries:5,retryDelay:100});
 }
})().catch(error=>{console.error(error);server.close();process.exitCode=1;});
