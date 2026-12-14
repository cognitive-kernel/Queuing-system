(function(){
'use strict';
const digits=s=>String(s).replace(/[0-9]/g,x=>'۰۱۲۳۴۵۶۷۸۹'[+x]);
const iso=a=>a[0]+'-'+String(a[1]).padStart(2,'0')+'-'+String(a[2]).padStart(2,'0');
const fmt=x=>{try{const j=Jalali.toJalali(...x.split('-').map(Number));return digits(j[0]+'/'+String(j[1]).padStart(2,'0')+'/'+String(j[2]).padStart(2,'0'))}catch(e){return x}};
const names=['فروردین','اردیبهشت','خرداد','تیر','مرداد','شهریور','مهر','آبان','آذر','دی','بهمن','اسفند'],dayNames=['ش','ی','د','س','چ','پ','ج'];
const tehranToday=()=>{
 const parts=new Intl.DateTimeFormat('en',{timeZone:'Asia/Tehran',year:'numeric',month:'2-digit',day:'2-digit'}).formatToParts(new Date());
 return ['year','month','day'].map(k=>parts.find(p=>p.type===k).value).join('-');
};
function enhance(root=document){
root.querySelectorAll('[data-calendar]').forEach(button=>{
 if(button.dataset.calendarBound==='1')return;
 button.dataset.calendarBound='1';
 const parent=button.closest('.calendar-field'),field=parent?.querySelector('.iso-date');
 if(!field)return;
 const placeholder=button.dataset.placeholder||button.textContent.trim()||'انتخاب تاریخ';
 let selected=field.value,popup=null;
 // Report periods may start with an empty value. Use Tehran today for the
 // visible calendar month without assigning an unintended filter date.
 let initial=selected||tehranToday(),year,month;
 try{[year,month]=Jalali.toJalali(...initial.split('-').map(Number))}
 catch(e){selected='';field.value='';[year,month]=Jalali.toJalali(...tehranToday().split('-').map(Number))}
 button.textContent=selected?fmt(selected)+' ▾':placeholder+' ▾';
 function close(){if(popup){popup.remove();popup=null}}
 function render(){
  if(!popup)return;popup.replaceChildren();
  const head=document.createElement('div');head.className='calendar-head';
  const prev=document.createElement('button');prev.type='button';prev.textContent='→';prev.onclick=()=>{month--;if(month<1){month=12;year--}render()};
  const next=document.createElement('button');next.type='button';next.textContent='←';next.onclick=()=>{month++;if(month>12){month=1;year++}render()};
  prev.setAttribute('aria-label','ماه قبل');next.setAttribute('aria-label','ماه بعد');
  prev.disabled=year===1200&&month===1;next.disabled=year===1700&&month===12;
  const monthSelect=document.createElement('select');monthSelect.setAttribute('aria-label','ماه');
  names.forEach((name,i)=>monthSelect.add(new Option(name,String(i+1))));
  monthSelect.value=String(month);monthSelect.onchange=()=>{month=Number(monthSelect.value);render()};
  const yearSelect=document.createElement('select');yearSelect.setAttribute('aria-label','سال');
  for(let y=1200;y<=1700;y++)yearSelect.add(new Option(digits(y),String(y)));
  yearSelect.value=String(year);yearSelect.onchange=()=>{year=Number(yearSelect.value);render()};
  head.append(prev,monthSelect,yearSelect,next);popup.append(head);
  const grid=document.createElement('div');grid.className='calendar-grid';
  dayNames.forEach(d=>{const el=document.createElement('span');el.textContent=d;grid.append(el)});
  let first;try{first=Jalali.toGregorian(year,month,1)}catch(e){return}
  const offset=(new Date(Date.UTC(first[0],first[1]-1,first[2])).getUTCDay()+1)%7;
  for(let i=0;i<offset;i++)grid.append(document.createElement('span'));
  const today=tehranToday();
  for(let d=1;d<=31;d++){
   let greg;try{greg=Jalali.toGregorian(year,month,d)}catch(e){continue}
   const value=iso(greg),el=document.createElement('button');el.type='button';el.textContent=digits(d);
   if(value===selected)el.className='selected';

   if(value<today&&!button.hasAttribute('data-allow-past'))el.disabled=true;
   el.onclick=()=>{selected=value;field.value=value;button.textContent=fmt(value)+' ▾';close()};
   grid.append(el);
  }
  popup.append(grid);
  if(button.hasAttribute('data-clearable')){
   const clear=document.createElement('button');clear.type='button';clear.className='calendar-clear';clear.textContent='پاک کردن تاریخ';
   clear.onclick=()=>{selected='';field.value='';button.textContent=placeholder+' ▾';close()};
   popup.append(clear);
  }
 }
 button.onclick=()=>{if(popup){close();return}popup=document.createElement('div');popup.className='calendar-popup';parent.append(popup);render()};
 document.addEventListener('click',e=>{if(popup&&!e.composedPath().includes(parent))close()});
 document.addEventListener('keydown',e=>{if(e.key==='Escape')close()});
});
}
window.queueDatepickerEnhance=enhance;
enhance();
})();
