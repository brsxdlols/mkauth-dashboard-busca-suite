(function(){'use strict';
if(!/\/admin\/conf_admin\.(?:hhvm|php)$/.test(location.pathname))return;
function mount(){
 const fields=Array.from(document.querySelectorAll('input[type="radio"]'));
 const first=fields.find(input=>input.value==='180'&&fields.some(other=>other.name===input.name&&other.value==='600'));
 if(!first||document.getElementById('mka-admin-extended-logout'))return;
 const anchor=first.closest('label')||first;
 const parent=anchor.parentElement;
 const label=document.createElement('label');label.className='radio';label.style.marginLeft='12px';
 const input=document.createElement('input');input.type='radio';input.name=first.name;input.value='525600';input.id='mka-admin-extended-logout';
 label.append(input,document.createTextNode(' 365 dias (prazo estendido)'));parent.append(label);
 const note=document.createElement('p');note.className='help';note.textContent='Op\u00c3\u0192\u00c2\u00a7\u00c3\u0192\u00c2\u00a3o global. N\u00c3\u0192\u00c2\u00a3o equivale a nunca expirar: o navegador e a limpeza de sess\u00c3\u0192\u00c2\u00b5es podem encerrar o acesso antes. O logout manual continua funcionando. Evite em computadores compartilhados. Use Gravar para salvar.';parent.append(note);
 let changed=false;for(const field of [...fields,input])if(field.name===first.name)field.addEventListener('change',()=>{changed=true;});
 fetch('/admin/addons/dashboard/admin_logout_value.php',{cache:'no-store',credentials:'same-origin'}).then(r=>{if(!r.ok)throw Error('unavailable');return r.json();}).then(data=>{if(!changed&&data.minutes===525600)input.checked=true;}).catch(()=>{});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();
