(function(){
 'use strict';
 if(!/\/cliente_(ins|alt)\.(hhvm|php)$/.test(location.pathname)||window.mkaDashboardPgFlagsForm)return;
 window.mkaDashboardPgFlagsForm=true;
 const inserting=/\/cliente_ins\.(hhvm|php)$/.test(location.pathname);
 let fields=[];
 function mark(){
  for(const name of fields)for(const input of document.querySelectorAll('[name="'+name+'"]')){
   if(input.type==='radio')input.checked=String(input.value).toLowerCase()==='sim';
   else if(input.type==='checkbox'){input.checked=true;input.value='sim';}
   else input.value='sim';
  }
 }
 fetch('/admin/addons/dashboard/pg_flags_state.php',{credentials:'same-origin',cache:'no-store'}).then(response=>{if(!response.ok)throw Error('Policy unavailable');return response.json();}).then(state=>{
  if(state.enabled===true)fields.push('pgcorte','pgaviso');
  if(inserting&&state.simultaneous===true)fields.push('simultaneo');
  if(!fields.length)return;
  mark();document.addEventListener('submit',mark,true);
  new MutationObserver(mark).observe(document.body,{childList:true,subtree:true});
 }).catch(()=>{/* Server-side enforcement remains authoritative. */});
}());
