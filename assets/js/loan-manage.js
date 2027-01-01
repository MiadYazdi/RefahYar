(function(){'use strict';
function en(s){return String(s).replace(/[۰-۹]/g,function(c){return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c);}).replace(/[٠-٩]/g,function(c){return '٠١٢٣٤٥٦٧٨٩'.indexOf(c);});}
function money(el){var raw=en(el.value).replace(/[,٬\s]/g,'');if(!/^\d*$/.test(raw)){el.setCustomValidity('فقط مبلغ صحیح به تومان وارد کنید.');return;}el.setCustomValidity('');var n=Number(raw),out=el.closest('form').querySelector('[data-lm-money-label]');if(out)out.textContent=n.toLocaleString('en-US')+' تومان · '+(n>=1e9?(n/1e9).toLocaleString('en-US')+' میلیارد تومان':(n/1e6).toLocaleString('en-US')+' میلیون تومان');}
document.addEventListener('click',function(e){var step=e.target.closest('[data-lm-step]');if(step){var input=step.parentNode.querySelector('input');if(Number(step.dataset.lmStep)>0)input.stepUp();else input.stepDown();input.dispatchEvent(new Event('input',{bubbles:true}));}
var ask=e.target.closest('[data-lm-confirm]');if(ask&&!window.confirm(ask.dataset.lmConfirm)){e.preventDefault();return;}
var exportBtn=e.target.closest('[data-lm-export]');if(exportBtn){var root=exportBtn.closest('.pzl-lm'),t=root.querySelector('[data-lm-export-table]');if(!t)return;var lines=Array.from(t.rows).map(function(r){return Array.from(r.cells).slice(0,7).map(function(c){var v=c.innerText.trim();if(/^[=+@-]/.test(v))v="'"+v;return '"'+v.replace(/"/g,'""')+'"';}).join(',');});var a=document.createElement('a'),u=URL.createObjectURL(new Blob(['\ufeff'+lines.join('\r\n')],{type:'text/csv;charset=utf-8'}));a.href=u;a.download='loans.csv';a.click();setTimeout(function(){URL.revokeObjectURL(u);},1000);}
});
document.addEventListener('input',function(e){if(e.target.matches('[data-lm-money]'))money(e.target);if(e.target.name==='new_num'){var title=e.target.form.querySelector('[name=title]');if(title && (!title.dataset.edited || /^وام \d+$/.test(title.value)))title.value='وام '+e.target.value;}if(e.target.name==='title')e.target.dataset.edited='1';});
document.addEventListener('focusout',function(e){if(e.target.matches('[data-lm-money]')){var raw=en(e.target.value).replace(/[,٬\s]/g,'');if(/^\d+$/.test(raw))e.target.value=Number(raw).toLocaleString('en-US');}});
document.querySelectorAll('[data-lm-money]').forEach(money);
document.querySelectorAll('.pzl-lm form').forEach(function(form){if(form.querySelector('[name=lm_action][value=quota]'))form.classList.add('lm-quota-form');});
})();
// Sort all non-paginated management tables; existing server-side request sorting is retained.
(function(){
function normalized(s){return s.replace(/[۰-۹]/g,function(c){return '۰۱۲۳۴۵۶۷۸۹'.indexOf(c);}).replace(/[٠-٩]/g,function(c){return '٠١٢٣٤٥٦٧٨٩'.indexOf(c);}).trim();}
document.querySelectorAll('.pzl-lm table').forEach(function(table){
 var body=table.tBodies[0];if(!body)return;
 table.querySelectorAll('thead th').forEach(function(th,index){
  if(th.querySelector('a,button') || /عملیات/.test(th.textContent))return;
  var label=th.textContent.trim(),button=document.createElement('button');button.type='button';button.textContent=label;button.title='مرتب‌سازی بر اساس '+label;th.textContent='';th.dataset.lmSort=index;th.appendChild(button);
  button.addEventListener('click',function(){var desc=th.getAttribute('aria-sort')==='ascending';table.querySelectorAll('th[aria-sort]').forEach(function(h){h.removeAttribute('aria-sort');});th.setAttribute('aria-sort',desc?'descending':'ascending');var rows=Array.from(body.rows);if(rows.some(function(r){return r.cells.length!==table.tHead.rows[0].cells.length;}))return;
   rows.sort(function(a,b){var x=normalized(a.cells[index].innerText),y=normalized(b.cells[index].innerText),nx=x.replace(/[,٬]/g,''),ny=y.replace(/[,٬]/g,'');var n=/^\d+(\.\d+)?$/.test(nx)&&/^\d+(\.\d+)?$/.test(ny)?Number(nx)-Number(ny):x.localeCompare(y,'fa',{numeric:true});return desc?-n:n;});rows.forEach(function(row){body.appendChild(row);});
  });
 });
});
})();
