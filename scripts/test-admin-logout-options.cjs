const fs=require('fs'),assert=require('assert'),path=require('path');
const root=path.resolve(__dirname,'..');
const puppeteer=require(process.env.PUPPETEER_MODULE_PATH||'puppeteer-core');
(async()=>{
 const browser=await puppeteer.launch({executablePath:process.env.CONTRACT_TEST_BROWSER,headless:true});
 try{for(const width of [390,1280])for(const layout of ['nested','native','native-wrapped'])for(const minutes of [180,600,525600]){
  const page=await browser.newPage();await page.setViewport({width,height:700});
  await page.setRequestInterception(true);page.on('request',r=>{
   if(r.url().includes('admin_logout_value.php'))return r.respond({status:200,contentType:'application/json',body:JSON.stringify({minutes})});
   let controls=layout==='nested'?'<label class="radio"><input type="radio" name="timelogout" value="180" checked>180</label><label class="radio"><input type="radio" name="timelogout" value="600">600</label>':'<input id="native180" class="is-checkradio is-small is-success" type="radio" name="timelogout" value="180" checked><label for="native180">180</label><input id="native600" class="is-checkradio is-small is-success" type="radio" name="timelogout" value="600"><label for="native600">600</label>';
   if(layout==='native-wrapped')controls=controls.replace(/(<input[^>]+><label[^>]+>[^<]+<\/label>)/g,'<span class="radio">$1</span>');
   r.respond({status:200,contentType:'text/html',body:'<form method="post"><div>'+controls+'</div><button>Gravar</button></form>'});
  });
  await page.goto('http://fixture.local/admin/conf_admin.hhvm');
  if(process.env.NATIVE_RADIO_CSS)await page.addStyleTag({content:fs.readFileSync(process.env.NATIVE_RADIO_CSS,'utf8')});
  await page.addScriptTag({content:fs.readFileSync(path.join(root,'addons/shared/admin_logout_options.js'),'utf8')});
  await page.waitForSelector('#mka-admin-extended-logout');
  if(minutes===525600)await page.waitForFunction(()=>document.getElementById('mka-admin-extended-logout').checked);
  const data=await page.$eval('#mka-admin-extended-logout',n=>({checked:n.checked,name:n.name,value:n.value,classes:n.className}));
  assert.equal(data.value,'525600');assert.equal(data.name,'timelogout');assert.equal(data.checked,minutes===525600);
  assert.equal(await page.$$eval('input[type=radio]',n=>n.length),3);
  const note=await page.$eval('p.help',n=>n.textContent);assert(note.startsWith('Op\u00e7\u00e3o'.replace(/\\u([a-f0-9]{4})/g,(_,s)=>String.fromCharCode(parseInt(s,16)))));
  if(layout!=='nested'){
   assert.equal(data.classes,'is-checkradio is-small is-success');
   const sizes=await page.evaluate(()=>['native600','mka-admin-extended-logout'].map(id=>{const n=document.querySelector('label[for="'+id+'"]');const css=getComputedStyle(n,'::before');return {width:css.width,height:css.height,top:css.top,font:getComputedStyle(n).fontSize,y:n.getBoundingClientRect().y};}));
   assert.deepEqual(sizes[0],sizes[1]);
   if(process.env.NATIVE_RADIO_CSS){assert(parseFloat(sizes[1].width)>0);const content=await page.$eval('label[for="mka-admin-extended-logout"]',n=>getComputedStyle(n,'::before').content);assert.notEqual(content,'none');}
   await page.click('label[for="mka-admin-extended-logout"]');
  }else await page.click('#mka-admin-extended-logout');
  assert.equal(await page.$eval('form',f=>new FormData(f).get('timelogout')),'525600');
  await page.close();
 }

 const failed=await browser.newPage();await failed.setRequestInterception(true);
 failed.on('request',r=>r.url().includes('admin_logout_value.php')?r.respond({status:403,contentType:'application/json',body:'{}'}):r.respond({status:200,contentType:'text/html',body:'<form><label><input type="radio" name="timelogout" value="180">180</label><label><input type="radio" name="timelogout" value="600" checked>600</label></form>'}));
 await failed.goto('http://fixture.local/admin/conf_admin.hhvm');
 await failed.addScriptTag({content:fs.readFileSync(path.join(root,'addons/shared/admin_logout_options.js'),'utf8')});
 await failed.waitForFunction(()=>{const n=document.querySelector('[role=status]');return n&&!n.hidden&&n.textContent.includes('HTTP 403');});
 assert.equal(await failed.$eval('#mka-admin-extended-logout',n=>n.checked),false);
 const error=await failed.$eval('[role=status]',n=>n.textContent);assert(error.startsWith('Não foi possível confirmar'));
 await failed.close();
 console.log('PASS: native and nested radio styles, equal dimensions/baseline, selection, accents and form payload');
 }finally{await browser.close();}
})().catch(e=>{console.error(e);process.exit(1)});
