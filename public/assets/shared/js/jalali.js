/* Offline Persian calendar based on the built-in ECMAScript Intl Persian calendar.
   No CDN, no network requests and no third-party dependency. */
(function(){
'use strict';
const formatter=new Intl.DateTimeFormat('en-u-ca-persian',{timeZone:'UTC',year:'numeric',month:'numeric',day:'numeric'});
function fromUTC(ms){const p=formatter.formatToParts(new Date(ms));let data={};p.forEach(x=>{if(x.type==='year'||x.type==='month'||x.type==='day')data[x.type]=Number(x.value)});return [data.year,data.month,data.day]}
function toJalali(y,m,d){return fromUTC(Date.UTC(Number(y),Number(m)-1,Number(d)))}
function toGregorian(jy,jm,jd){
 jy=Number(jy);jm=Number(jm);jd=Number(jd);
 if(jy<1200||jy>1700||jm<1||jm>12||jd<1||jd>31)throw Error('Invalid date');
 const target=jy*400+jm*32+jd;
 let low=Date.UTC(jy+621,2,15),high=Date.UTC(jy+622,2,25),day=86400000;
 while(low<=high){
  const mid=Math.floor((low+high)/(2*day))*day;
  const j=fromUTC(mid),val=j[0]*400+j[1]*32+j[2];
  if(val===target){const d=new Date(mid);return [d.getUTCFullYear(),d.getUTCMonth()+1,d.getUTCDate()]}
  if(val<target)low=mid+day;else high=mid-day;
 }
 throw Error('Invalid Jalali day');
}
window.Jalali={toJalali,toGregorian};
})();