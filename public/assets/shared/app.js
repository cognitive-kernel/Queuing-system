(function(){
'use strict';
const digits=s=>String(s).replace(/[0-9]/g,x=>'۰۱۲۳۴۵۶۷۸۹'[+x]);
const iso=a=>a[0]+'-'+String(a[1]).padStart(2,'0')+'-'+String(a[2]).padStart(2,'0');
const fmt=x=>{try{const j=Jalali.toJalali(...x.split('-').map(Number));return digits(j[0]+'/'+String(j[1]).padStart(2,'0')+'/'+String(j[2]).padStart(2,'0'))}catch(e){return x}};
document.querySelectorAll('[data-jdate]').forEach(x=>x.textContent=fmt(x.dataset.jdate));
document.querySelectorAll('[data-confirm]').forEach(b=>b.onclick=e=>{if(!confirm(b.dataset.confirm))e.preventDefault()});
const names=['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'],dayNames=['ش','ی','د','س','چ','پ','ج'];
document.querySelectorAll('[data-calendar]').forEach(button=>{
 const parent=button.closest('.calendar-field'),field=parent.querySelector('.iso-date');
 if(!field)return;
 let selected=field.value,[year,month]=Jalali.toJalali(...field.value.split('-').map(Number)),popup=null;
 button.textContent=fmt(selected)+' ▾';
 function close(){if(popup){popup.remove();popup=null}}
 function render(){
  if(!popup)return;popup.replaceChildren();
  const head=document.createElement('div');head.className='calendar-head';
  const prev=document.createElement('button');prev.type='button';prev.textContent='→';prev.onclick=()=>{month--;if(month<1){month=12;year--}render()};
  const next=document.createElement('button');next.type='button';next.textContent='←';next.onclick=()=>{month++;if(month>12){month=1;year++}render()};
  const title=document.createElement('strong');title.textContent=names[month-1]+' '+digits(year);head.append(prev,title,next);popup.append(head);
  const grid=document.createElement('div');grid.className='calendar-grid';
  dayNames.forEach(d=>{const el=document.createElement('span');el.textContent=d;grid.append(el)});
  let first;try{first=Jalali.toGregorian(year,month,1)}catch(e){return}
  const offset=(new Date(Date.UTC(first[0],first[1]-1,first[2])).getUTCDay()+1)%7;
  for(let i=0;i<offset;i++)grid.append(document.createElement('span'));
  for(let d=1;d<=31;d++){
   let greg;try{greg=Jalali.toGregorian(year,month,d)}catch(e){continue}
   const value=iso(greg),el=document.createElement('button');el.type='button';el.textContent=digits(d);
   if(value===selected)el.className='selected';
   const now=new Date(),today=now.toLocaleDateString('en-CA',{timeZone:'Asia/Tehran'}).replace(/\//g,'-');
   if(value<today&&!button.hasAttribute('data-allow-past'))el.disabled=true;
   el.onclick=()=>{selected=value;field.value=value;button.textContent=fmt(value)+' ▾';close()};
   grid.append(el);
  }
  popup.append(grid);
 }
 button.onclick=()=>{if(popup){close();return}popup=document.createElement('div');popup.className='calendar-popup';parent.append(popup);render()};
 document.addEventListener('click',e=>{if(popup&&!parent.contains(e.target))close()});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
});
})();