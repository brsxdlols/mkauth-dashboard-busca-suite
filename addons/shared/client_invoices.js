(function(){
'use strict';
if(window.mkaClientInvoicesLoaded)return;window.mkaClientInvoicesLoaded=true;
var financialReturnRefresh=false,directNoteLaunch=false;
var scrollState=null, selectedCard=null, activeTrigger=null, highlightTimer=null;
var child,childBody,childTitle,childTools,childStatus,childFrame,childController,childRefresh=false;
var modal,body,caption,detailsLink,createInvoiceButton,prev,next,pager,controller,generation=0,uuid,currentPage=1;
function node(tag,text){var el=document.createElement(tag);if(text!==undefined)el.textContent=text;return el;}
function money(value){var raw=String(value||'').replace(/[^0-9,.-]/g,'');if(raw.includes(','))raw=raw.replace(/\./g,'').replace(',','.');var amount=Number(raw);return raw!==''&&Number.isFinite(amount)?amount.toLocaleString('pt-BR',{style:'currency',currency:'BRL'}):String(value||'—');}
function date(value){var match=String(value||'').match(/^(\d{4})-(\d{2})-(\d{2})/);return match?match[3]+'/'+match[2]+'/'+match[1]:'Não informado';}
function clearCardHighlightLater(){
 if(highlightTimer!==null)window.clearTimeout(highlightTimer);
 var card=selectedCard;
 highlightTimer=window.setTimeout(function(){highlightTimer=null;if(card&&(!modal||!modal.open))card.classList.remove('invoice-client-selected');},2000);
}
function centerSelectedCard(){
 if(!selectedCard||scrollState)return;
 var root=document.documentElement,rect=selectedCard.getBoundingClientRect();
 var height=window.innerHeight||root.clientHeight;
 var target=Math.max(0,window.scrollY+rect.top+rect.height/2-height/2);
 var behavior=[root.style.getPropertyValue('scroll-behavior'),root.style.getPropertyPriority('scroll-behavior')];
 root.style.setProperty('scroll-behavior','auto');window.scrollTo(window.scrollX,target);
 if(behavior[0])root.style.setProperty('scroll-behavior',behavior[0],behavior[1]);else root.style.removeProperty('scroll-behavior');
}
function lockPage(){
 if(scrollState)return;
 var root=document.documentElement,page=document.body;
 scrollState={x:window.scrollX,y:window.scrollY,body:{},root:{}};
 ['position','top','left','width','overflow','overscroll-behavior','padding-right'].forEach(function(key){scrollState.body[key]=[page.style.getPropertyValue(key),page.style.getPropertyPriority(key)];});
 ['overflow','scroll-behavior'].forEach(function(key){scrollState.root[key]=[root.style.getPropertyValue(key),root.style.getPropertyPriority(key)];});
 var gap=Math.max(0,window.innerWidth-root.clientWidth),padding=parseFloat(window.getComputedStyle(page).paddingRight)||0;
 root.style.setProperty('overflow','hidden');page.style.setProperty('position','fixed');page.style.setProperty('top',(-scrollState.y)+'px');page.style.setProperty('left',(-scrollState.x)+'px');page.style.setProperty('width','100%');page.style.setProperty('overflow','hidden');page.style.setProperty('overscroll-behavior','none');
 if(gap)page.style.setProperty('padding-right',(padding+gap)+'px');
}
function unlockPage(){
 if(!scrollState)return;var saved=scrollState;scrollState=null;
 Object.keys(saved.body).forEach(function(key){var entry=saved.body[key];if(entry[0])document.body.style.setProperty(key,entry[0],entry[1]);else document.body.style.removeProperty(key);});
 var root=document.documentElement;root.style.setProperty('scroll-behavior','auto');var overflow=saved.root.overflow;if(overflow[0])root.style.setProperty('overflow',overflow[0],overflow[1]);else root.style.removeProperty('overflow');window.scrollTo(saved.x,saved.y);
 var behavior=saved.root['scroll-behavior'];if(behavior[0])root.style.setProperty('scroll-behavior',behavior[0],behavior[1]);else root.style.removeProperty('scroll-behavior');
 if(activeTrigger){activeTrigger.setAttribute('aria-expanded','false');activeTrigger.focus({preventScroll:true});}
 clearCardHighlightLater();
}
function rememberDetailsReturn(event){
 if(event&&(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey||event.button>0))return;
 var saved={uuid:uuid,x:scrollState?scrollState.x:window.scrollX,y:scrollState?scrollState.y:window.scrollY,path:location.pathname+location.search};
 try{var state=Object.assign({},history.state||{});state.mkaInvoiceReturn=saved;history.replaceState(state,'');}catch(error){}
 if(modal&&modal.open)modal.close();
}
function restoreDetailsReturn(){
 var saved=history.state&&history.state.mkaInvoiceReturn;
 if(!saved||saved.path!==location.pathname+location.search)return;
 window.requestAnimationFrame(function(){window.requestAnimationFrame(function(){
  var trigger=Array.from(document.querySelectorAll('[data-invoices-uuid]')).find(function(link){return link.dataset.invoicesUuid===saved.uuid;});
  if(selectedCard)selectedCard.classList.remove('invoice-client-selected');selectedCard=trigger?trigger.closest('.client-row'):null;if(selectedCard)selectedCard.classList.add('invoice-client-selected');clearCardHighlightLater();
  var root=document.documentElement,behavior=[root.style.getPropertyValue('scroll-behavior'),root.style.getPropertyPriority('scroll-behavior')];root.style.setProperty('scroll-behavior','auto');window.scrollTo(Number(saved.x)||0,Number(saved.y)||0);if(behavior[0])root.style.setProperty('scroll-behavior',behavior[0],behavior[1]);else root.style.removeProperty('scroll-behavior');
  try{var state=Object.assign({},history.state||{});delete state.mkaInvoiceReturn;history.replaceState(state,'');}catch(error){}
 });});
}
window.addEventListener('pageshow',restoreDetailsReturn);
function create(){
 modal=node('dialog');modal.className='client-invoices-modal';modal.setAttribute('aria-labelledby','client-invoices-title');
 var header=node('header'),heading=node('div'),title=node('h2','Faturas em aberto');title.id='client-invoices-title';caption=node('p');heading.append(title,caption);var close=node('button','Fechar ×');close.type='button';close.addEventListener('click',function(){modal.close();});header.append(heading,close);
 body=node('div');body.className='client-invoices-body';body.setAttribute('aria-live','polite');
 var footer=node('footer');prev=node('button','Anterior');next=node('button','Próxima');prev.type=next.type='button';pager=node('span');footer.append(prev,pager,next);prev.addEventListener('click',function(){load(currentPage-1);});next.addEventListener('click',function(){load(currentPage+1);});
 var actions=node('div');actions.className='client-invoices-actions';createInvoiceButton=node('button','Lançar boleto');createInvoiceButton.type='button';createInvoiceButton.className='invoice-create-button';createInvoiceButton.hidden=true;actions.append(createInvoiceButton);detailsLink=node('a','Ver mais detalhes');detailsLink.hidden=true;actions.append(detailsLink);
 modal.append(header,body,actions,footer);document.body.append(modal);modal.addEventListener('close',function(){generation++;if(controller)controller.abort();unlockPage();if(financialReturnRefresh){financialReturnRefresh=false;window.location.reload();}});modal.addEventListener('click',function(event){if(event.target===modal){var r=modal.getBoundingClientRect();if(event.clientX<r.left||event.clientX>r.right||event.clientY<r.top||event.clientY>r.bottom)modal.close();}});
}
async function load(page){
 if(controller)controller.abort();detailsLink.hidden=true;createInvoiceButton.hidden=true;controller=new AbortController();var ticket=++generation;prev.disabled=next.disabled=true;body.replaceChildren(node('p','Consultando faturas…'));pager.textContent='';
 try{var response=await fetch('/admin/addons/busca_inteligente/client_invoices_api.php?'+new URLSearchParams({uuid:uuid,page:page}),{credentials:'same-origin',cache:'no-store',signal:controller.signal});var data;try{data=await response.json();}catch(e){throw Error('Não foi possível consultar as faturas. Recarregue a página e tente novamente.');}if(!response.ok)throw Error(data.error||'Não foi possível consultar as faturas.');if(ticket!==generation||!modal.open)return;
 createInvoiceButton.hidden=!data.create_url;createInvoiceButton.onclick=function(){if(data.create_url)openNative('Lançar boleto',data.create_url,'create');};detailsLink.href=data.details_url;detailsLink.onclick=rememberDetailsReturn;detailsLink.target='_self';detailsLink.hidden=!data.details_url;
 updateFinancialBadge(data.financial_note_count);caption.textContent=data.client.nome+' · '+data.client.login;currentPage=data.page;pager.textContent=data.total+' fatura(s) · Página '+data.page+' de '+data.pages;prev.disabled=data.page<=1;next.disabled=data.page>=data.pages;body.replaceChildren();
 if(!data.invoices.length){body.append(node('p','Nenhuma fatura em aberto para este cliente.'));return;}
 var table=node('table'),head=node('thead'),row=node('tr');['Fatura','Vencimento','Valor a liquidar','Situação','Ações'].forEach(function(text){var th=node('th',text);th.scope='col';row.append(th);});head.append(row);table.append(head);var tbody=node('tbody');data.invoices.forEach(function(invoice){var tr=node('tr');[invoice.recibo||String(invoice.id),date(invoice.datavenc),money(invoice.valor),Number(invoice.overdue)?'Vencida':'Em aberto'].forEach(function(value){tr.append(node('td',value));});if(invoice.boleto_url){var titleLink=node('a',invoice.recibo||String(invoice.id));titleLink.href='#boleto';titleLink.addEventListener('click',function(event){event.preventDefault();openNative('Boleto / PDF',invoice.boleto_url,'boleto',invoice);});tr.firstElementChild.replaceChildren(titleLink);}if(invoice.financial_note){var noteFlag=node('small');noteFlag.innerHTML='<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 24 24" width="18" height="18" aria-hidden="true"><path d="M12 3 1.5 21h21Z" fill="#facc15" stroke="#ca8a04" stroke-linejoin="round"/><path d="M12 8v6" stroke="#713f12" stroke-width="2" stroke-linecap="round"/><circle cx="12" cy="17.5" r="1.1" fill="#713f12"/></svg>';noteFlag.className='invoice-financial-note-label';noteFlag.title='Nota financeira em aberto'+(invoice.financial_note.promised_on?' · Previsto '+date(invoice.financial_note.promised_on):'');noteFlag.setAttribute('aria-label',noteFlag.title);tr.firstElementChild.append(noteFlag);}var numberGroup=node('span');numberGroup.className='invoice-number-content';while(tr.firstElementChild.firstChild)numberGroup.append(tr.firstElementChild.firstChild);tr.firstElementChild.append(numberGroup);
if(Number(invoice.overdue))tr.lastElementChild.className='invoice-overdue';var action=node('div');action.className='invoice-row-actions';if(Number(invoice.overdue)){var calculate=node('button','Calcular juros');calculate.type='button';calculate.addEventListener('click',function(){calculateInterest(invoice,calculate,tr);});action.append(calculate);}
[['Receber',invoice.receive_url,'receive'],['Alterar',invoice.edit_url,'edit'],['Informações',invoice.info_url,'info'],['Boleto/PDF',invoice.boleto_url,'boleto'],['Enviar boleto',invoice.send_url,'send']].forEach(function(item){if(!item[1])return;var link=node('a',item[0]);link.href='#'+item[2];link.className='invoice-action-'+item[2];link.addEventListener('click',function(event){event.preventDefault();openNative(item[0],item[1],item[2],invoice);});action.append(link);});
var noteButton=node('button',invoice.financial_note?'⚑ Nota':'Nota');noteButton.type='button';noteButton.title=invoice.financial_note?'Ver nota financeira':'Adicionar nota financeira';if(invoice.financial_note)noteButton.className='invoice-financial-note-button';noteButton.addEventListener('click',function(){openFinancialNotes(invoice);});action.append(noteButton);
if(Number(invoice.has_pix)){var pix=node('button','PIX / QR Code');pix.type='button';pix.addEventListener('click',function(){openPix(invoice);});action.append(pix);}if(!action.children.length)action.textContent='—';var actionCell=node('td');actionCell.append(action);tr.append(actionCell);tbody.append(tr);});table.append(tbody);body.append(table,node('p','Use Calcular juros nas faturas vencidas para consultar os encargos de hoje.'));body.lastElementChild.className='invoice-note';
 }catch(error){if(error.name==='AbortError'||ticket!==generation)return;body.replaceChildren(node('p',error.message));body.firstElementChild.setAttribute('role','alert');}
}
function openChild(title){
 if(!child){
  child=node('dialog');child.className='client-invoice-action-modal';var header=node('header');childTitle=node('h2');childTitle.id='client-invoice-action-title';child.setAttribute('aria-labelledby',childTitle.id);var close=node('button','Voltar às faturas ×');close.type='button';close.addEventListener('click',function(){child.close();});header.append(childTitle,close);childTools=node('div');childTools.className='invoice-action-tools';childStatus=node('p');childStatus.setAttribute('role','status');childBody=node('div');childBody.className='invoice-action-body';child.append(header,childTools,childStatus,childBody);document.body.append(child);
  child.addEventListener('close',function(){if(childController)childController.abort();if(childFrame)childFrame.src='about:blank';childBody.replaceChildren();if(directNoteLaunch){directNoteLaunch=false;var refresh=childRefresh;childRefresh=false;unlockPage();if(refresh)window.location.reload();return;}if(childRefresh){financialReturnRefresh=true;childRefresh=false;if(modal.open)load(currentPage);}});
 }
 if(childController)childController.abort();childController=new AbortController();child.className='client-invoice-action-modal';childTitle.textContent=title;childBody.replaceChildren();childTools.replaceChildren();childStatus.textContent='';childFrame=null;childRefresh=false;child.querySelector('header button').textContent=directNoteLaunch?'Fechar ×':'Voltar às faturas ×';if(!child.open)child.showModal();
}
function tool(label,callback){var button=node('button',label);button.type='button';button.addEventListener('click',callback);childTools.append(button);return button;}

function updateFinancialBadge(count){
 if(!selectedCard||typeof selectedCard.querySelector!=='function')return;
 var badge=selectedCard.querySelector('.financial-note-badge');if(!Number(count)){if(badge)badge.remove();return;}
 if(!badge){badge=node('a');badge.className='financial-note-badge client-action-btn';badge.href='#faturas-em-aberto';badge.setAttribute('data-invoices-uuid',uuid);(selectedCard.querySelector('.client-action-toolbar')||selectedCard).append(badge);}var flag=node('i');flag.className='fa-solid fa-flag';flag.setAttribute('aria-hidden','true');badge.replaceChildren(flag);badge.title='Ver notas financeiras ('+count+')';badge.setAttribute('aria-label',badge.title);
}
async function openFinancialNotes(invoice){
 openChild('Nota financeira · Fatura '+(invoice.recibo||invoice.id));var signal=childController.signal;
 childStatus.textContent='Consultando notas…';
 try{var response=await fetch('invoice_notes_api.php?'+new URLSearchParams({uuid:uuid,invoice:invoice.id}),{credentials:'same-origin',cache:'no-store',signal:signal});var data=await response.json();if(!response.ok)throw Error(data.error||'Não foi possível consultar a nota.');if(signal.aborted)return;renderFinancialNotes(invoice,data);}
 catch(error){if(error.name!=='AbortError')childStatus.textContent=error.message;}
}
function renderFinancialNotes(invoice,data){
 child.classList.add('is-financial-note');childBody.replaceChildren();childStatus.textContent='';var pendingPayload='',pendingKey='';
 var current=data.history[0],active=current&&current.kind==='note',summary=node('section');summary.className='financial-current-note';summary.append(node('strong',active?'Nota atual':(current?'Nota encerrada':'Nenhuma nota registrada')));
 if(active){summary.append(node('p',current.note));var stamp=String(current.created_at||'').replace(/^(\d{4})-(\d{2})-(\d{2})/,'$3/$2/$1');summary.append(node('span','Registrada por '+current.operator+' · '+stamp));if(current.promised_on)summary.append(node('p','Pagamento combinado: '+date(current.promised_on)));}else summary.append(node('p',current?'Os registros anteriores continuam no histórico.':'Adicione uma nota para acompanhar esta fatura.'));childBody.append(summary);
 var protectedNow=data.protection.enabled&&data.protection.until&&String(data.protection.until).slice(0,10)>=data.today;
 var protectionCard=node('section');protectionCard.className='financial-protection-card';protectionCard.append(node('strong','Prazo sem bloqueio'));var protection=node('span');protection.className='financial-trust-status'+(protectedNow?' is-active':'');protection.textContent=protectedNow?'Ativo até '+date(data.protection.until):(data.protection.enabled&&data.protection.until?'Prazo vencido em '+date(data.protection.until):'Nenhum prazo ativo');protectionCard.append(protection);childBody.append(protectionCard);
 var launcher=node('div');launcher.className='financial-note-launcher';var add=node('button',active?'Adicionar atualização':'Adicionar nota');add.type='button';add.className='is-primary';launcher.append(add);childBody.append(launcher);
 var form=node('div');form.className='invoice-financial-note-form financial-note-editor';form.hidden=true;form.append(node('h3',active?'Nova atualização':'Nova nota'));var fields=node('div');fields.className='financial-note-fields';
 var noteLabel=node('label','Mensagem'),text=node('textarea');text.className='financial-note-message';text.maxLength=4000;text.rows=3;text.placeholder='Ex.: cliente combinou o pagamento para dia 27.';noteLabel.append(text);
 var dateLabel=node('label'),dateCaption=node('span','Data combinada (opcional)'),promise=node('input');dateLabel.append(dateCaption);promise.className='financial-note-date';promise.type='date';if(active)promise.value=current.promised_on||'';dateLabel.append(promise);fields.append(noteLabel,dateLabel);
 var trust=node('div');trust.className='financial-note-trust';var holdLabel=node('label'),hold=node('input');hold.type='checkbox';hold.disabled=!data.can_protect;holdLabel.append(hold,node('span',' Conceder prazo sem bloqueio até a data combinada'));
 var recentLabel=node('label'),recent=node('input');recent.type='checkbox';recentLabel.className='financial-recent-confirmation';recentLabel.append(recent,node('span',' Confirmar novo prazo (último concedido por '+(data.recent_unlock?data.recent_unlock.operator:'')+').'));recentLabel.hidden=true;
 hold.addEventListener('change',function(){recentLabel.hidden=!hold.checked||!data.recent_unlock;dateCaption.textContent=hold.checked?'Data combinada (obrigatória para o prazo)':'Data combinada (opcional)';promise.required=hold.checked;promise.min=hold.checked?data.today:'';if(hold.checked&&!promise.value)promise.focus();});
 trust.append(holdLabel,node('small','Marque para conceder ou atualizar o prazo sem bloqueio. Desmarcado, salva apenas a nota com a data informada e mantém o prazo atual.'),recentLabel);form.append(fields,trust);
 var actions=node('div');actions.className='financial-note-form-actions';var save=node('button',active?'Salvar atualização':'Salvar nota');save.type='button';save.className='is-primary';save.disabled=true;text.addEventListener('input',function(){save.disabled=!text.value.trim();});save.addEventListener('click',function(){send('save',save);});var cancel=node('button','Cancelar');cancel.type='button';cancel.addEventListener('click',function(){form.hidden=true;text.value='';save.disabled=true;hold.checked=false;recent.checked=false;hold.dispatchEvent(new Event('change'));add.focus();});actions.append(save,cancel);form.append(actions);childBody.append(form);
 var ending=node('section');ending.className='financial-note-ending';ending.hidden=true;ending.append(node('h3',active?'Encerrar nota?':'Encerrar prazo sem bloqueio?'),node('p',active?'A nota sairá do destaque e continuará no histórico. Esta ação não registra pagamento da fatura.':'O bloqueio automático por atraso poderá voltar a ocorrer.'));
 var removeLabel=node('label'),removeHold=node('input');removeHold.type='checkbox';removeHold.disabled=!data.can_protect;removeHold.checked=!active&&!!data.protection.enabled&&!!data.can_protect;removeLabel.append(removeHold,node('span',active?' Encerrar também o prazo sem bloqueio deste cadastro':' Encerrar o prazo sem bloqueio deste cadastro'));removeLabel.hidden=!data.protection.enabled;ending.append(removeLabel);
 var finish=node('button',active?'Confirmar encerramento':'Encerrar prazo');finish.type='button';finish.className='financial-note-finish';finish.addEventListener('click',function(){send('resolve',finish);});var back=node('button','Cancelar');back.type='button';back.addEventListener('click',function(){ending.hidden=true;});var endActions=node('div');endActions.className='financial-note-form-actions';endActions.append(finish,back);ending.append(endActions);childBody.append(ending);
 if(data.can_write){add.addEventListener('click',function(){ending.hidden=true;form.hidden=false;text.focus();});if(active||data.protection.enabled){var endToggle=node('button',active?'Encerrar nota':'Encerrar prazo');endToggle.type='button';endToggle.className='financial-note-end-toggle';endToggle.addEventListener('click',function(){form.hidden=true;ending.hidden=!ending.hidden;});launcher.append(endToggle);}}else{launcher.replaceChildren(node('p','Somente consulta.'));}
 var history=node('details');history.className='invoice-financial-note-history';history.append(node('summary','Ver histórico ('+data.history.length+')'));data.history.forEach(function(entry){var item=node('article');var stamp=String(entry.created_at||'').replace(/^(\d{4})-(\d{2})-(\d{2})/, '$3/$2/$1');item.append(node('strong',(entry.kind==='resolved'?'Nota encerrada':'Atualização')+' · '+entry.operator+' · '+stamp),node('p',entry.note));if(entry.promised_on)item.append(node('p','Pagamento: '+date(entry.promised_on)));if(entry.protected_until)item.append(node('p','Prazo concedido: '+date(entry.protected_until)));history.append(item);});childBody.append(history);
 async function send(action,button){
  if(action==='resolve'&&!active&&!removeHold.checked){childStatus.textContent='Marque a opção para remover o prazo de confiança.';return;}
  if(action==='save'&&(!String(text.value||'').trim()||(hold.checked&&!promise.value))){childStatus.textContent=!String(text.value||'').trim()?'Escreva a mensagem.':'Escolha a data combinada.';if(!String(text.value||'').trim())text.focus();else promise.focus();return;}
  var signal=childController.signal;button.disabled=true;var values={uuid:uuid,invoice:invoice.id,csrf:data.csrf,action:action,note:action==='resolve'?'':text.value,promised_on:action==='resolve'?'':promise.value,protect:action==='save'&&hold.checked?'1':'0',confirm_recent:recent.checked?'1':'0',remove_protection:action==='resolve'&&removeHold.checked?'1':'0',expected_protection_until:String(data.protection.until||''),request_key:'note_'+Date.now().toString(36)+'_'+Math.random().toString(36).slice(2)};
  var payload=JSON.stringify([values.action,values.note,values.promised_on,values.protect,values.confirm_recent,values.remove_protection,values.expected_protection_until]);if(payload!==pendingPayload){pendingPayload=payload;pendingKey=values.request_key;}else values.request_key=pendingKey;childRefresh=true;button.textContent=action==='resolve'?'Encerrando…':'Registrando…';childStatus.textContent=action==='resolve'?'Encerrando nota…':'Registrando nova nota…';
  try{var response=await fetch('invoice_notes_api.php',{method:'POST',credentials:'same-origin',headers:{'Content-Type':'application/x-www-form-urlencoded;charset=UTF-8'},body:new URLSearchParams(values).toString(),signal:signal});var result=await response.json();if(!response.ok)throw Error(result.error||'Não foi possível salvar.');if(signal.aborted)return;updateFinancialBadge(result.client_note_count);renderFinancialNotes(invoice,result);childStatus.textContent=values.remove_protection==='1'?'Prazo de confiança removido. O bloqueio automático por atraso poderá voltar a ocorrer.':action==='resolve'?'Nota encerrada. Histórico e prazo sem bloqueio preservados.':values.protect==='1'?'Nova nota registrada e prazo concedido.':'Atualização registrada no acompanhamento e no histórico.';}catch(error){if(error.name!=='AbortError'){childStatus.textContent=error.message;button.disabled=false;button.textContent=action==='resolve'?(active?'Confirmar encerramento':'Encerrar prazo'):(active?'Salvar atualização':'Salvar nota');}}
 }
}
function renderInvoiceInfo(doc,frame,invoice){
 var tables=Array.from(doc.querySelectorAll('table.table')).filter(function(table){return table.querySelector('tr.is-selected');});
 if(!tables.some(function(table){return /dados do t[ií]tulo/i.test(table.querySelector('tr.is-selected').textContent);}))return false;
 var grid=node('div');grid.className='invoice-info-grid';var updatedAmount=null,amountStateAdded=false;
 async function copyLine(button,digits){
  try{await navigator.clipboard.writeText(digits);button.textContent='Linha copiada';}
  catch(error){
   var fallback=node('textarea');fallback.value=digits;fallback.readOnly=true;fallback.setAttribute('aria-label','Linha digitável para copiar');button.parentNode.append(fallback);fallback.focus();fallback.select();
   try{if(document.execCommand('copy')){fallback.remove();button.textContent='Linha copiada';return;}}catch(ignored){}
   button.textContent='Selecione e copie a linha';
  }
 }

 tables.forEach(function(table){
  var heading=table.querySelector('tr.is-selected'),title=heading.textContent.trim();if(/c[oó]digo pix/i.test(title))return;
  var card=node('section');card.className='invoice-info-card '+(/financeir/i.test(title)?'invoice-info-financial':/pessoais|cliente/i.test(title)?'invoice-info-personal':'invoice-info-title');card.append(node('h3',title));var fields=node('div');fields.className='invoice-info-fields';
  Array.from(table.rows).forEach(function(row){
   if(row===heading||row.classList.contains('is-selected'))return;
   var cells=Array.from(row.cells);if(!cells.length||row.querySelector('button,input,select,textarea'))return;
   if(cells.length===1){var content=cells[0].textContent.trim();if(content&&!/^informa[çc][õo]es/i.test(content))fields.append(node('p',content));return;}
   for(var i=0;i<cells.length;i+=2){if(!cells[i+1])break;var label=cells[i].textContent.trim(),value=cells[i+1].textContent.trim();if(!label&&!value)continue;var field=node('div');field.className='invoice-info-field';field.append(node('span',label),node('strong',value||'—'));
    if(/^valor\s*:?$/i.test(label)){
     field.classList.add('invoice-info-amount');
     if(!amountStateAdded&&invoice){
      amountStateAdded=true;
      if(Number(invoice.overdue)){
       updatedAmount=node('div');updatedAmount.className='invoice-info-updated';updatedAmount.setAttribute('aria-live','polite');updatedAmount.append(node('span','Valor atualizado com juros:'),node('strong','Consultando…'));field.append(updatedAmount);
      }else{var noInterest=node('small','Sem juros');noInterest.className='invoice-info-no-interest';field.append(noInterest);}
     }
    }
    if(/^vencimento/i.test(label))field.classList.add('invoice-info-due');
    if(/^vencidos/i.test(label))field.classList.add('invoice-info-overdue-count');
    if(/^pagos/i.test(label))field.classList.add('invoice-info-paid-count');
    if(/linha\s+digit[áa]vel/i.test(label)){
     field.classList.add('invoice-info-bill-line');var digits=value.replace(/\D/g,'');
     if(digits.length===47||digits.length===48){var copy=node('button','Copiar linha digitável');copy.type='button';copy.className='invoice-copy-bill-line';copy.setAttribute('aria-live','polite');copy.addEventListener('click',copyLine.bind(null,copy,digits));field.append(copy);}
    }
    fields.append(field);}
  });
  if(fields.children.length){card.append(fields);grid.append(card);}
 });
 var pix=doc.querySelector('#foo');
 if(pix&&pix.value.trim()){
  var card=node('section');card.className='invoice-info-card invoice-info-pix';card.append(node('h3','PIX · Copia e cola'));var code=node('textarea');code.readOnly=true;code.rows=3;code.value=pix.value.trim();code.setAttribute('aria-label','Código PIX copia e cola');card.append(code);var copy=node('button','Copiar PIX');copy.type='button';copy.addEventListener('click',async function(){try{await navigator.clipboard.writeText(code.value);copy.textContent='PIX copiado';}catch(error){code.focus();code.select();copy.textContent='Selecione e copie o código';}});card.append(copy);grid.append(card);
 }
 child.classList.add('is-invoice-info');frame.className='invoice-native-info-source';childBody.append(grid);childStatus.textContent='Informações do MK-AUTH, organizadas para consulta.';
 if(updatedAmount)loadInvoiceInfoInterest(invoice,updatedAmount,frame);
 if(invoice){[['Receber',invoice.receive_url,'receive'],['Alterar título',invoice.edit_url,'edit'],['Boleto / PDF',invoice.boleto_url,'boleto'],['Enviar boleto',invoice.send_url,'send']].forEach(function(action){if(action[1])tool(action[0],function(){openNative(action[0],action[1],action[2],invoice);});});}
 return true;
}
function fitBoletoPreview(frame,doc){
 if(doc.querySelector('embed[type="application/pdf"],object[type="application/pdf"]')||doc.getElementById('mka-boleto-sheet'))return;
 var tables=Array.from(doc.querySelectorAll('table'));if(!tables.length)return;
 var widths=tables.map(function(t){return Math.max(t.scrollWidth,t.getBoundingClientRect().width);});
 var width=Math.ceil(Math.max.apply(null,widths));
 var sheet=doc.createElement('div');sheet.id='mka-boleto-sheet';sheet.style.width=width+'px';
 Array.from(doc.body.childNodes).forEach(function(n){sheet.append(n);});doc.body.append(sheet);
 var style=doc.createElement('style');style.textContent='@media screen{html{overflow-x:hidden!important}body{margin:0!important;padding:0!important;min-width:0!important;width:auto!important}#mka-boleto-sheet{position:absolute;top:0;left:0;transform-origin:top left;display:flow-root;box-sizing:border-box}#mka-boleto-sheet>table{margin-left:0!important;margin-right:0!important}}@media print{#mka-boleto-sheet{position:static!important;transform:none!important;width:auto!important}body{height:auto!important}}';doc.head.append(style);
 function fit(){
  if(frame.contentDocument!==doc)return;
  var available=Math.max(1,frame.clientWidth-8),availableHeight=Math.max(1,frame.clientHeight-8),height=Math.max(1,sheet.scrollHeight),scale=Math.min(1,available/width,availableHeight/height);
  sheet.style.transform='scale('+scale+')';sheet.style.left=Math.max(0,(available-width*scale)/2)+'px';doc.body.style.height=Math.ceil(sheet.scrollHeight*scale)+'px';
 }
 fit();frame.contentWindow.addEventListener('resize',fit);if(doc.fonts)doc.fonts.ready.then(fit);
 Array.from(sheet.querySelectorAll('img')).forEach(function(image){if(!image.complete)image.addEventListener('load',fit,{once:true});});
 if(window.ResizeObserver){var observer=new ResizeObserver(fit);observer.observe(frame);if(childController)childController.signal.addEventListener('abort',function(){observer.disconnect();},{once:true});}
}
function fitInvoiceCreate(doc,kind){
 var quantity=doc.querySelector(kind==='receive'?'select[name=formapag]':'select[name=parcelas]');if(!quantity||!quantity.form)return;
 var form=quantity.form,fields=kind==='receive'?Array.from(form.children).filter(function(field){return field.classList.contains('field');}):Array.from(form.querySelectorAll('.field')).filter(function(field){return !field.parentElement.closest('.field');});
 if(!fields.length)return;
 var grid;if(kind==='receive'){grid=form;grid.classList.add('mka-invoice-create-grid');Array.from(form.children).forEach(function(item){if(item.tagName==='DIV'&&!item.classList.contains('field'))item.classList.add('mka-create-full');});}else{grid=doc.createElement('div');grid.className='mka-invoice-create-grid';fields[0].parentNode.insertBefore(grid,fields[0]);}
 fields.forEach(function(field){if(field.querySelector('textarea')||!field.querySelector('input:not([type=hidden]):not([type=submit]):not([type=button]),select,textarea'))field.classList.add('mka-create-full');if(kind!=='receive')grid.append(field);});
 var style=doc.createElement('style');style.textContent='html,body{min-height:0!important}body{padding-top:0!important}.hero .hero-body{padding:12px 16px!important}.hero .title{font-size:21px!important;line-height:1.3!important;margin:0 0 8px!important}.hero .subtitle{font-size:15px!important;line-height:1.4!important;margin:0!important}.hero .title+.subtitle{margin-top:0!important}.section{padding:14px 16px!important}.mka-invoice-create-grid{display:grid;grid-template-columns:repeat(3,minmax(0,1fr));gap:12px 16px}.mka-invoice-create-grid>.field{margin:0!important;min-width:0}.mka-invoice-create-grid .label{font-size:13px;margin-bottom:5px}.mka-invoice-create-grid input,.mka-invoice-create-grid select{font-size:14px}.mka-invoice-create-grid .select{width:100%}.mka-invoice-create-grid select{width:100%}.mka-invoice-create-grid textarea{min-height:70px!important;height:70px;font-size:14px}.mka-invoice-create-grid>.mka-create-full{grid-column:1/-1}@media(max-width:650px){.mka-invoice-create-grid{grid-template-columns:repeat(2,minmax(0,1fr))}}@media(max-width:420px){.mka-invoice-create-grid{grid-template-columns:1fr}}';doc.head.append(style);
}
function openNative(title,url,kind,invoice){
 openChild(title+(invoice?' · Fatura '+(invoice.recibo||invoice.id):''));child.classList.add('is-native');childRefresh=kind==='receive'||kind==='edit'||kind==='create';childStatus.textContent='Carregando tela do MK-AUTH…';
 var frame=node('iframe');childFrame=frame;frame.title=title;frame.setAttribute('sandbox','allow-forms allow-scripts allow-same-origin allow-downloads allow-modals'+(kind==='send'?' allow-popups allow-popups-to-escape-sandbox':''));frame.addEventListener('load',function(){
  if(!child.open||childFrame!==frame)return;childStatus.textContent=kind==='create'?'Escolha a quantidade de boletos mensais e a data do primeiro vencimento. O valor informado será usado em cada boleto.':childRefresh?'Conclua a operação no formulário e volte às faturas para atualizar a lista.':kind==='send'?'Escolha o canal, confira a mensagem e confirme o envio no formulário nativo.':'';
  try{var doc=frame.contentDocument;if(!doc||!doc.body)return;if(kind==='create'){var quantity=doc.querySelector('select[name=parcelas]');var quantityField=quantity&&quantity.closest('.field');var quantityLabel=quantityField&&quantityField.querySelector('label');if(quantityLabel)quantityLabel.textContent='Quantidade de boletos mensais';}var style=doc.createElement('style');style.textContent='.navbar,#systopop,#systopo,#rodape,footer{display:none!important}html{padding-top:0!important}body{padding-top:12px!important}';doc.head.append(style);if(kind==='create'||kind==='receive')fitInvoiceCreate(doc,kind);if(kind==='info'&&renderInvoiceInfo(doc,frame,invoice))return;if(kind==='boleto')fitBoletoPreview(frame,doc);doc.querySelectorAll('form').forEach(function(form){form.target='_self';});if(kind!=='send')frame.contentWindow.open=function(next){if(next)frame.src=new URL(next,frame.contentWindow.location.href).href;return frame.contentWindow;};frame.contentWindow.close=function(){if(child.open&&childFrame===frame)child.close();};doc.addEventListener('click',function(event){var control=event.target.closest('button,a,input[type=button],input[type=submit]');if(!control)return;var label=String(control.value||control.textContent||'').trim(),code=String(control.getAttribute('onclick')||'')+' '+String(control.getAttribute('href')||'');if(/^fechar\s*[×x]?$/i.test(label)||/\b(?:window|self)\.close\s*\(/i.test(code)){event.preventDefault();event.stopImmediatePropagation();if(child.open&&childFrame===frame)child.close();}},true);doc.addEventListener('keydown',function(event){if(event.key==='Escape'){event.preventDefault();child.close();}});
  }catch(error){childStatus.textContent='Conteúdo do emissor exibido dentro do modal.';}
 });
 if(kind==='send'){
  if(!invoice||!Number.isInteger(Number(invoice.id))||Number(invoice.id)<1||!/^\/admin\/send_titulo\.(?:hhvm|php)$/.test(url)){childStatus.textContent='Formulário de envio indisponível.';return;}
  // This POST selects the invoice in the native composer; only its Enviar button sends a message.
  frame.name='mka-invoice-send-'+invoice.id+'-'+Date.now();childBody.append(frame);
  var compose=node('form');compose.method='POST';compose.action=url;compose.target=frame.name;compose.hidden=true;
  var titleField=node('input');titleField.type='hidden';titleField.name='titulo[]';titleField.value=String(Number(invoice.id));compose.append(titleField);document.body.append(compose);compose.submit();compose.remove();
 }else{frame.src=url;childBody.append(frame);}
 if(kind==='boleto'){
  if(invoice&&invoice.download_url)tool('Baixar PDF',function(){downloadPdf(invoice);});
  tool('Imprimir / Salvar PDF',function(){try{frame.contentWindow.focus();frame.contentWindow.print();}catch(error){childStatus.textContent='A impressão deve ser feita pelos controles do documento exibido.';}});
 }
 if((kind==='info'||kind==='boleto')&&invoice&&Number(invoice.has_pix))tool('PIX / QR Code e copia e cola',function(){openPix(invoice);});
}
async function downloadPdf(invoice){
 childStatus.textContent='Preparando download do PDF…';
 try{var response=await fetch(invoice.download_url,{credentials:'same-origin',cache:'no-store',signal:childController.signal});if(!response.ok){var error=await response.json();throw Error(error.error||'PDF indisponível.');}if(!String(response.headers.get('Content-Type')).includes('application/pdf'))throw Error('O emissor não retornou um PDF.');var blob=await response.blob();if(!child.open)return;var url=URL.createObjectURL(blob),link=node('a');link.href=url;link.download='boleto-'+invoice.id+'.pdf';document.body.append(link);link.click();link.remove();setTimeout(function(){URL.revokeObjectURL(url);},60000);childStatus.textContent='Download do PDF iniciado.';
 }catch(error){if(error.name!=='AbortError')childStatus.textContent=error.message||'Não foi possível baixar o PDF.';}
}
async function openPix(invoice){
 openChild('PIX / QR Code · Fatura '+(invoice.recibo||invoice.id));childStatus.textContent='Consultando PIX existente…';var signal=childController.signal;
 try{var response=await fetch('/admin/addons/busca_inteligente/client_invoices_api.php?'+new URLSearchParams({uuid:uuid,pix:invoice.id}),{credentials:'same-origin',cache:'no-store',signal:signal});var data=await response.json();if(!response.ok)throw Error(data.error||'Não foi possível consultar o PIX.');if(signal.aborted||!child.open)return;childStatus.textContent='Código PIX da fatura selecionada.';
 if(data.pix.image){var image=node('img');image.src=data.pix.image;image.alt='QR Code PIX desta fatura';image.width=image.height=220;childBody.append(image);}
 var code=node('textarea');code.value=data.pix.code;code.readOnly=true;code.rows=4;code.setAttribute('aria-label','Código PIX copia e cola');childBody.append(code);tool('Copiar PIX',async function(){try{await navigator.clipboard.writeText(code.value);childStatus.textContent='PIX copiado.';}catch(error){code.focus();code.select();childStatus.textContent='Selecione e copie o código PIX.';}});
 }catch(error){if(error.name!=='AbortError')childStatus.textContent=error.message;}
}
async function fetchInvoiceInterest(requestedUuid,invoice,signal){
 var response=await fetch('/admin/addons/busca_inteligente/client_invoices_api.php?'+new URLSearchParams({uuid:requestedUuid,invoice:invoice.id}),{credentials:'same-origin',cache:'no-store',signal:signal});
 var data;try{data=await response.json();}catch(error){throw Error('Não foi possível consultar o valor atualizado.');}
 if(!response.ok)throw Error(data.error||'Não foi possível calcular os encargos.');
 var c=data.calculation;if(!c||!String(c.total==null?'':c.total).trim()||!Number.isFinite(Number(c.total))||Number(c.total)<0)throw Error('Valor atualizado indisponível.');
 return c;
}
async function loadInvoiceInfoInterest(invoice,target,frame){
 var requestedUuid=uuid,signal=childController.signal;
 function current(){return !signal.aborted&&child.open&&childFrame===frame&&target.isConnected;}
 try{
  var c=await fetchInvoiceInterest(requestedUuid,invoice,signal);if(!current())return;
  target.replaceChildren(node('span','Valor atualizado com juros:'),node('strong',money(c.total)),node('small','Multa e juros calculados até '+date(c.as_of)+'.'));
 }catch(error){
  if(error.name==='AbortError'||!current())return;
  target.classList.add('is-unavailable');target.replaceChildren(node('span','Valor atualizado com juros:'),node('strong','Indisponível'),node('small',error.message||'Consulte o cálculo no recebimento nativo.'));
 }
}
async function calculateInterest(invoice,button,row){
 var requestedUuid=uuid,ticket=generation;button.disabled=true;button.textContent='Calculando…';
 try{
  var c=await fetchInvoiceInterest(requestedUuid,invoice,controller.signal);if(ticket!==generation||!modal.open)return;
  var detail=node('tr'),cell=node('div');cell.colSpan=5;cell.className='invoice-calculation';detail.className='invoice-extra-row';
  cell.append(node('strong','Valor atualizado: '+money(c.total)),node('p',c.days_late+' dia(s) em atraso · Cálculo em '+date(c.as_of)));
  var lines=[['Base do título, com acréscimos/descontos',money(c.base)],['Multa única ('+c.fine_rate.toLocaleString('pt-BR')+'%)',money(c.fine)],['Juros/mora ('+c.daily_rate.toLocaleString('pt-BR')+'% ao dia × '+c.days_late+' dias)',money(c.interest)]];
  if(Number(c.rounding_adjustment))lines.push(['Ajuste de arredondamento',money(c.rounding_adjustment)]);
  lines.forEach(function(line){cell.append(node('p',line[0]+': '+line[1]));});cell.append(node('p','Cálculo baseado nas configurações de multa e juros da conta bancária vinculada ao cliente e nos valores e lançamentos do seu financeiro, conforme as regras nativas do MK-AUTH. Esta consulta não altera a fatura.'));
  openChild('Cálculo de juros · Fatura '+(invoice.recibo||invoice.id));childBody.append(cell);button.disabled=false;button.textContent='Ver cálculo';
 }catch(error){if(error.name==='AbortError'||ticket!==generation)return;button.disabled=false;button.textContent='Tentar calcular novamente';var errorLine=node('p',error.message||'Não foi possível calcular.');errorLine.className='invoice-interest-error';errorLine.setAttribute('role','alert');var action=button.parentNode;var previousError=action.querySelector('.invoice-interest-error');if(previousError)previousError.remove();action.append(errorLine);}
}
async function openClientFinancialNote(){
 directNoteLaunch=true;lockPage();openChild('Nota financeira');childStatus.textContent='Consultando notas…';var signal=childController.signal;
 try{
  for(var page=1;page<=1000;page++){
   var response=await fetch('/admin/addons/busca_inteligente/client_invoices_api.php?'+new URLSearchParams({uuid:uuid,page:page}),{credentials:'same-origin',cache:'no-store',signal:signal});var data=await response.json();if(!response.ok)throw Error(data.error||'Não foi possível consultar as notas.');if(signal.aborted)return;
   var invoice=data.invoices.find(function(item){return !!item.financial_note;});if(invoice){openFinancialNotes(invoice);return;}
   if(page>=data.pages)break;
  }
  childStatus.textContent='Não há nota financeira em aberto para este cliente.';
 }catch(error){if(error.name!=='AbortError')childStatus.textContent=error.message;}
}
document.addEventListener('click',function(event){var target=event.target.closest('[data-invoices-uuid]');if(!target)return;event.preventDefault();if(!modal)create();uuid=target.dataset.invoicesUuid;caption.textContent='';
 if(activeTrigger)activeTrigger.setAttribute('aria-expanded','false');activeTrigger=target;activeTrigger.setAttribute('aria-expanded','true');
 if(highlightTimer!==null){window.clearTimeout(highlightTimer);highlightTimer=null;}if(selectedCard)selectedCard.classList.remove('invoice-client-selected');selectedCard=target.closest('.client-row');if(selectedCard)selectedCard.classList.add('invoice-client-selected');
 if(target.classList.contains('financial-note-badge')){centerSelectedCard();openClientFinancialNote();return;}if(!modal.open){centerSelectedCard();lockPage();try{modal.showModal();}catch(error){unlockPage();throw error;}}load(1);});
}());
