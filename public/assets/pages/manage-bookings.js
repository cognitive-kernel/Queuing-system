'use strict';
document.addEventListener('DOMContentLoaded',()=>{
 const root=document.getElementById('manager-calendar');
 if(!root)return;
 const form=document.getElementById('calendar-move-form'), status=document.getElementById('calendar-status');
 let selected=null,busy=false;
 function select(button){
  if(busy)return;
  selected=button;
  root.querySelectorAll('.calendar-booking').forEach(b=>b.setAttribute('aria-pressed',String(b===button)));
  status.textContent='زمان آزاد مقصد را انتخاب کنید.';
 }
 function move(target){
  if(!selected||busy)return;
  if(!window.confirm('نوبت انتخابی به تاریخ '+target.dataset.date+' ساعت '+target.dataset.time+' منتقل شود؟'))return;
  busy=true;
  form.elements.namedItem('id').value=selected.dataset.booking;
  form.elements.namedItem('date').value=target.dataset.date;
  form.elements.namedItem('time').value=target.dataset.time;
  form.action=root.dataset.endpoint;
  status.textContent='در حال ثبت جابه‌جایی…';
  form.requestSubmit();
 }
 root.querySelectorAll('.calendar-booking').forEach(b=>{
  b.setAttribute('aria-pressed','false');
  b.addEventListener('click',()=>select(b));
  b.addEventListener('dragstart',e=>{select(b);e.dataTransfer.setData('text/plain',b.dataset.booking);e.dataTransfer.effectAllowed='move';});
 });
 root.querySelectorAll('.calendar-target').forEach(t=>{
  t.addEventListener('click',()=>move(t));
  t.addEventListener('dragover',e=>{if(selected&&!busy){e.preventDefault();e.dataTransfer.dropEffect='move';t.classList.add('drag-over');}});
  t.addEventListener('dragleave',()=>t.classList.remove('drag-over'));
  t.addEventListener('drop',e=>{e.preventDefault();t.classList.remove('drag-over');if(selected&&e.dataTransfer.getData('text/plain')===selected.dataset.booking)move(t);});
 });
});
