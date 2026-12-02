const fs=require('fs'),path=require('path'),vm=require('vm'),assert=require('assert');
const source=fs.readFileSync(path.join(__dirname,'../addons/dashboard/pg_flags_form.js'),'utf8');
async function check(enabled){
 const controls={pgcorte:[{type:'radio',value:'sim',checked:false},{type:'radio',value:'nao',checked:true}],pgaviso:[{type:'checkbox',value:'nao',checked:false}]},listeners={};
 const context={window:{},location:{pathname:'/admin/cliente_alt.hhvm'},document:{body:{},querySelectorAll(selector){return controls[selector.includes('pgcorte')?'pgcorte':'pgaviso'];},addEventListener(event,fn){listeners[event]=fn;}},MutationObserver:class{observe(){}},fetch:async(url,options)=>{assert.equal(options.credentials,'same-origin');assert(url.endsWith('pg_flags_state.php'));return {ok:true,json:async()=>({enabled})};}};
 vm.runInNewContext(source,context);await new Promise(resolve=>setImmediate(resolve));
 assert.equal(controls.pgcorte[0].checked,enabled);assert.equal(controls.pgcorte[1].checked,!enabled);assert.equal(controls.pgaviso[0].checked,enabled);
 if(enabled){controls.pgcorte[0].checked=false;controls.pgcorte[1].checked=true;listeners.submit();assert(controls.pgcorte[0].checked&&!controls.pgcorte[1].checked);assert.equal(controls.pgaviso[0].value,'sim');}else assert.equal(listeners.submit,undefined);
}
(async()=>{await check(false);await check(true);console.log('PASS Dashboard policy respects disabled preference and marks radios/checkboxes when enabled, including submit');})().catch(error=>{console.error(error);process.exitCode=1;});
