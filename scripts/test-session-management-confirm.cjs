const fs=require('fs'),path=require('path'),{spawn}=require('child_process');
(async()=>{let profile=fs.mkdtempSync(path.join(require('os').tmpdir(),'mka-session-confirm-'));let chrome=spawn(process.env.CHROME_BIN||(process.platform==='win32'?'C:/Program Files/Google/Chrome/Application/chrome.exe':'/usr/bin/google-chrome'),['--headless=new','--no-sandbox','--disable-gpu','--disable-extensions','--no-first-run','--disable-background-networking','--remote-debugging-port=0','--user-data-dir='+profile,'about:blank'],{windowsHide:true,stdio:['ignore','ignore','pipe']});chrome.stderr.on('data',d=>process.stderr.write(d));let ws;
try{let portfile=path.join(profile,'DevToolsActivePort');for(let i=0;!fs.existsSync(portfile)&&i<600;i++)await new Promise(r=>setTimeout(r,100));await new Promise(r=>setTimeout(r,350));let port=fs.readFileSync(portfile,'utf8').split('\n')[0];let tabs=await(await fetch('http://127.0.0.1:'+port+'/json/list')).json();ws=new WebSocket(tabs.find(t=>t.type==='page'&&t.url==='about:blank').webSocketDebuggerUrl);await new Promise(r=>ws.addEventListener('open',r,{once:true}));let next=0,pending=new Map();ws.addEventListener('message',e=>{let m=JSON.parse(e.data);if(pending.has(m.id)){let f=pending.get(m.id);pending.delete(m.id);m.error?f.reject(m.error):f.resolve(m.result);}});let call=(method,params={})=>new Promise((resolve,reject)=>{let id=++next;pending.set(id,{resolve,reject});ws.send(JSON.stringify({id,method,params}));});


const assert=require('assert');await call('Page.enable');await call('Emulation.setDeviceMetricsOverride',{width:390,height:844,deviceScaleFactor:1,mobile:true});
let tree=await call('Page.getFrameTree');await call('Page.setDocumentContent',{frameId:tree.frameTree.frame.id,html:'<!doctype html><meta name="viewport" content="width=device-width,initial-scale=1"><div id="session-message"></div><article class="session"><form data-session-logout data-session-user="operator"><input name="csrf" value="fixture"><button>Deslogar</button></form></article>'});
const script=fs.readFileSync(path.join(__dirname,'../addons/dashboard/web_sessions.js'),'utf8');
await call('Runtime.evaluate',{expression:'window.requests=[];window.fetch=async(u,o)=>{requests.push(o.body.get("reason"));return {ok:true,json:async()=>({ok:true,message:"ok"})}};window.setTimeout=()=>0;'+script});
async function evaluate(expression){let r=await call('Runtime.evaluate',{expression,returnByValue:true,awaitPromise:true});if(r.exceptionDetails)throw Error(r.exceptionDetails.text);return r.result.value;}
await evaluate('document.querySelector("form").requestSubmit()');assert.equal(await evaluate('!!document.querySelector("dialog[open]")'),true);
await evaluate('document.querySelector("[data-confirm]").click()');assert.equal(await evaluate('requests.length'),0);
assert(await evaluate('document.querySelector("[role=alert]").textContent.length>0'));
await evaluate('document.querySelector("[data-cancel]").click()');assert.equal(await evaluate('requests.length'),0);
await evaluate('document.querySelector("form").dataset.sessionUser="<img src=x onerror=alert(1)>";document.querySelector("form").requestSubmit()');assert.equal(await evaluate('document.querySelectorAll("dialog img").length'),0);
assert(await evaluate('document.querySelector("dialog").getBoundingClientRect().right<=innerWidth'));
await evaluate('document.querySelector("textarea").value="Homologacao autorizada";document.querySelector("[data-confirm]").click()');
for(let i=0;i<10&&await evaluate('!!document.querySelector(".session")');i++)await new Promise(r=>setTimeout(r,20));
assert.equal(await evaluate('requests[0]'),'Homologacao autorizada');assert.equal(await evaluate('!!document.querySelector(".session")'),false);
console.log('PASS reason modal: empty blocked, cancel no request, safe target text, mobile fit, reason POST and success');
}finally{if(ws)ws.close();chrome.kill();}})().catch(e=>{console.error(e);process.exitCode=1;});
