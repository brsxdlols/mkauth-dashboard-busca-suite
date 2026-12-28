(function(){
 'use strict';
 const groups=Array.from(document.querySelectorAll('[data-visit-preferences]'));
 if(!groups.length)return;
 const endpoint='/admin/addons/busca_inteligente/visit_reminders_api.php';
 async function request(url,payload){
  const response=await fetch(url,{credentials:'same-origin',cache:'no-store',...(payload?{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify(payload)}:{})});
  const data=await response.json();
  if(!response.ok){const error=new Error(data.error||'Não foi possível salvar os lembretes.');error.status=response.status;throw error;}
  return data;
 }
 function settings(value){
  if(!value||typeof value.enabled!=='boolean'||![0,5,10].includes(value.advance_minutes))throw Error('Preferências indisponíveis. Tente novamente.');
  return {enabled:value.enabled,advance_minutes:value.advance_minutes};
 }
 function mount(group){
  const kind=group.dataset.visitPreferences,enabled=group.querySelector('[data-visit-enabled]'),advance=group.querySelector('[data-visit-advance]'),status=group.querySelector('[role=status]'),retry=group.querySelector('[data-visit-retry]'),apply=group.querySelector('[data-visit-apply]');
  let saved=null,csrf='',busy=false;
  function controls(){apply.disabled=busy||!saved;enabled.disabled=busy||!saved;advance.disabled=busy||!saved||!saved.enabled;}
  function paint(){if(saved){enabled.value=saved.enabled?'1':'0';advance.value=String(saved.advance_minutes);}controls();}
  async function load(){
   busy=true;retry.hidden=true;status.textContent='Carregando preferências…';controls();
   try{const data=await request(endpoint+'?settings=1&scope=global&kind='+encodeURIComponent(kind));if(typeof data.csrf!=='string'||!data.csrf)throw Error('Sessão indisponível. Atualize a página.');saved=settings(data.settings);csrf=data.csrf;status.textContent=data.configured?'Regra global aplicada a todos os usuários.':'Clique em Aplicar para todos para usar estes valores como regra global.';}
   catch(error){saved=null;status.textContent=error.message;retry.hidden=error.status===403;}
   finally{busy=false;paint();}
  }
  async function save(){
   if(busy||!saved)return;
   const payload={action:'settings',scope:'global',kind,csrf,enabled:enabled.value==='1',advance_minutes:Number(advance.value)};
   busy=true;status.textContent='Salvando…';controls();
   try{const data=await request(endpoint,payload);saved=settings(data.settings);status.textContent='Preferências salvas para todos os usuários.';window.dispatchEvent(new Event('mka-visit-reminder-settings-changed'));}
   catch(error){status.textContent=error.message;}
   finally{busy=false;paint();}
  }
  enabled.addEventListener('change',save);advance.addEventListener('change',save);retry.addEventListener('click',load);apply.addEventListener('click',save);
  return load;
 }
 // The native admission guard admits only one background read at a time.
 (async()=>{for(const group of groups)await mount(group)();})();
})();
