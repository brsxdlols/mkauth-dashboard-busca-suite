(function(){'use strict';
if(!/\/admin\/conf_admin\.(?:hhvm|php)$/.test(location.pathname))return;
function mount(){
 const fields=Array.from(document.querySelectorAll('input[type="radio"]'));
 const first=fields.find(input=>input.value==='180'&&fields.some(other=>other.name===input.name&&other.value==='600'));
 if(!first||document.getElementById('mka-admin-extended-logout'))return;
 const group=fields.filter(field=>field.name===first.name);
 const last=group[group.length-1];
 const nextLabel=field=>field.nextElementSibling&&field.nextElementSibling.tagName==='LABEL'?field.nextElementSibling:null;
 const nativeLabel=nextLabel(first)||(first.labels&&Array.from(first.labels).find(label=>!label.contains(first)))||(first.labels&&first.labels[0]);
 const input=first.cloneNode(false);input.value='525600';input.id='mka-admin-extended-logout';input.checked=false;input.defaultChecked=false;input.removeAttribute('checked');
 const label=nativeLabel?nativeLabel.cloneNode(false):document.createElement('label');label.removeAttribute('id');label.htmlFor=input.id;
 label.textContent='365 dias (prazo estendido)';
 let parent;
 if(first.classList.contains('is-checkradio')){
  const option=document.createElement('span');option.style.display='inline-block';option.style.verticalAlign='middle';option.append(input,label);
  const anchor=last.closest('label')||nextLabel(last)||last;anchor.after(option);parent=option.parentElement;
 }else{
  const anchor=last.closest('label')||last;parent=anchor.parentElement;
  label.className=nativeLabel?nativeLabel.className:'radio';label.prepend(input,document.createTextNode(' '));anchor.after(label);
 }
 const note=document.createElement('p');note.className='help';note.textContent='Op\u00e7\u00e3o global. N\u00e3o equivale a nunca expirar: o navegador e a limpeza de sess\u00f5es podem encerrar o acesso antes. O logout manual continua funcionando. Evite em computadores compartilhados. Use Gravar para salvar.';parent.append(note);
 let changed=false;for(const field of [...fields,input])if(field.name===first.name)field.addEventListener('change',()=>{changed=true;});
 const savedStatus=document.createElement('p');savedStatus.className='help';savedStatus.setAttribute('role','status');savedStatus.hidden=true;parent.append(savedStatus);
 fetch('/admin/addons/dashboard/admin_logout_value.php',{cache:'no-store',credentials:'same-origin'}).then(r=>{if(!r.ok)throw Error('HTTP '+r.status);return r.json();}).then(data=>{if(!Number.isInteger(data.minutes))throw Error('resposta inesperada');if(!changed&&data.minutes===525600)input.checked=true;}).catch(error=>{savedStatus.hidden=false;savedStatus.textContent='N\u00e3o foi poss\u00edvel confirmar o prazo salvo ('+error.message+'). A sele\u00e7\u00e3o na tela pode n\u00e3o refletir o valor gravado.';});
}
if(document.readyState==='loading')document.addEventListener('DOMContentLoaded',mount,{once:true});else mount();
})();
