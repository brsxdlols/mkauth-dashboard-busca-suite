(function(){'use strict';
var form=document.querySelector('.cf-filters');if(!form)return;
var from=form.elements.from,to=form.elements.to,feedback=document.getElementById('cf-period-feedback');
function month(value){if(!/^20\d{2}-(0[1-9]|1[0-2])$/.test(value))return null;return Number(value.slice(0,4))*12+Number(value.slice(5))-1;}
function align(changed){var first=month(from.value),last=month(to.value);if(first===null||last===null)return;
 if(last<first||last-first>11){var other=changed===from?to:from;other.value=changed.value;if(feedback)feedback.textContent='Período ajustado para o mês selecionado. Para consultar vários meses, escolha o início e o fim (até 12 meses).';}
 else if(feedback)feedback.textContent='';
}
var lastChanged=to;
from.addEventListener('input',function(){lastChanged=from;});to.addEventListener('input',function(){lastChanged=to;});
form.addEventListener('submit',function(){align(lastChanged);});
from.addEventListener('change',function(){align(from);});to.addEventListener('change',function(){align(to);});
})();
