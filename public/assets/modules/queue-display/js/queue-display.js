(()=>{'use strict';
const root=document.getElementById('queue'), status=document.getElementById('connection');
const token=location.hash.slice(1);
let data=null,index=0,slideTimer=null,stopped=false,lastRender='';
let cursor=null,announcing=false,announcementTimer=null,audio=false;
let failures=0, retryAfter=0;
const pending=[],overlay=document.getElementById('announcement');
function stopAnnouncements(){clearTimeout(announcementTimer);pending.length=0;announcing=false;overlay.hidden=true;overlay.replaceChildren();if(window.speechSynthesis)window.speechSynthesis.cancel();}
function retryDelay(){return Math.max(retryAfter,Math.min(60000,1000*Math.pow(2,Math.min(failures,6))));}
function nextAnnouncement(){
 if(stopped||announcing||!pending.length)return;
 announcing=true;clearTimeout(slideTimer);
 let e=pending.shift();
 while(e&&Date.now()>e.deadline)e=pending.shift();
 if(!e){announcing=false;scheduleSlide();return;}
 overlay.replaceChildren(node('p','فراخوان نوبت'),node('strong',e.number),node('p',e.provider),node('p',e.room?'محل مراجعه: '+e.room:'لطفاً مراجعه کنید'));overlay.hidden=false;
 if(audio&&window.speechSynthesis&&window.SpeechSynthesisUtterance){
  const voice=window.speechSynthesis.getVoices().find(v=>v.lang.toLowerCase().startsWith('fa'));
  if(voice){const speech=new SpeechSynthesisUtterance('نوبت '+e.number.split('').join(' ')+'، '+e.provider+'، '+(e.room||''));speech.lang='fa-IR';speech.voice=voice;window.speechSynthesis.speak(speech);}
 }
 announcementTimer=setTimeout(()=>{overlay.hidden=true;announcing=false;if(window.speechSynthesis)window.speechSynthesis.cancel();if(pending.length)nextAnnouncement();else scheduleSlide();},data.announcement_seconds*1000);
}
document.getElementById('enable-audio').addEventListener('click',()=>{audio=true;document.getElementById('enable-audio').textContent='صدا فعال (در صورت پشتیبانی فارسی)';if(window.speechSynthesis)window.speechSynthesis.getVoices();});
function node(tag,text,cls){const n=document.createElement(tag);n.textContent=text;if(cls)n.className=cls;return n;}
function render(){
 if(!data)return;
 const groups=data.groups,cycle=data.mode==='hybrid'?groups.length+1:groups.length;
 if(index>=cycle)index=0;
 const visible=data.mode==='grid'||(data.mode==='hybrid'&&index===0)?groups:groups.slice(data.mode==='hybrid'?index-1:index,(data.mode==='hybrid'?index-1:index)+1);
 const signature=JSON.stringify(visible);if(signature===lastRender)return;lastRender=signature;
 const fragment=document.createDocumentFragment();
 for(const g of visible){const panel=node('article','');panel.append(node('h2',g.name),node('p',g.room||''));for(const t of g.tickets){const row=node('div','', 'ticket '+t.status);row.append(node('b',t.number),node('span',({waiting:'در انتظار',called:'فراخوان',serving:'در حال خدمت'})[t.status]||''));panel.append(row);}if(!g.tickets.length)panel.append(node('p','صف خالی است'));fragment.append(panel);}
 if(!visible.length)fragment.append(node('p','ارائه‌دهنده فعال وجود ندارد'));root.replaceChildren(fragment);
}
function scheduleSlide(){clearTimeout(slideTimer);if(announcing||!data||!['slide','hybrid'].includes(data.mode))return;slideTimer=setTimeout(()=>{index=(index+1)%Math.max(1,data.groups.length+(data.mode==='hybrid'?1:0));render();scheduleSlide();},data.slide_seconds*1000);}
async function poll(){
 if(stopped)return;
 const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),10000);
 try{const endpoint=new URL(root.dataset.endpoint,location.href);
 if(endpoint.origin!==location.origin||endpoint.searchParams.get('route')!=='queue-snapshot'||endpoint.username||endpoint.password){
  stopped=true;stopAnnouncements();clearTimeout(slideTimer);status.textContent='آدرس سرویس نمایشگر نامعتبر است';return;
 }
 if(cursor!==null)endpoint.searchParams.set('cursor',cursor);
 const response=await fetch(endpoint,{headers:{'X-Display-Token':token},credentials:'same-origin',redirect:'error',cache:'no-store',signal:controller.signal});if(response.status===403){stopped=true;stopAnnouncements();clearTimeout(slideTimer);data=null;root.replaceChildren();status.textContent='دسترسی نمایشگر نامعتبر یا ابطال شده';return;}if(response.status===429){retryAfter=15000;failures=Math.max(failures,1);status.textContent='محدودیت درخواست؛ تلاش مجدد';return;}if(!response.ok)throw Error('network');const next=await response.json();if(!next||!Array.isArray(next.groups)||!Array.isArray(next.events)||!['grid','slide','hybrid','single'].includes(next.mode)||!Number.isFinite(Number(next.refresh_seconds))||Number(next.refresh_seconds)<2||!Number.isFinite(Number(next.slide_seconds))||Number(next.slide_seconds)<5||!Number.isFinite(Number(next.announcement_seconds))||Number(next.announcement_seconds)<1||typeof next.cursor!=='string')throw Error('invalid snapshot');
 const wasDisconnected=failures>0;failures=0;retryAfter=0;const changed=!data||data.mode!==next.mode||data.slide_seconds!==next.slide_seconds;data=next;cursor=next.cursor;
 // A recovered connection may include already-expired calls; never replay them.
 if(wasDisconnected)stopAnnouncements();
 for(const event of next.events){if(event.ticket_status&&event.ticket_status!=='called')continue;const age=Number(event.age_seconds);if(!Number.isFinite(age)||age<0||age>=60)continue;event.deadline=Date.now()+(60-age)*1000;pending.push(event);}nextAnnouncement();document.getElementById('display-title').textContent=data.title;status.textContent='متصل — آخرین دریافت '+new Date().toLocaleTimeString('fa-IR');render();if(changed)scheduleSlide();}
 catch(e){failures++;status.textContent='ارتباط قطع است؛ اطلاعات ممکن است قدیمی باشد';}
 finally{clearTimeout(timeout);if(!stopped)setTimeout(poll,failures?retryDelay():Math.max(2000,Number(data?.refresh_seconds||5)*1000));}
}
document.getElementById('fullscreen').addEventListener('click',()=>document.documentElement.requestFullscreen?.().catch(()=>{}));
function clock(){document.getElementById('clock').textContent=new Date().toLocaleString('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran'});}clock();setInterval(clock,1000);
if(/^[a-f0-9]{64}$/.test(token))poll();else status.textContent='کلید نمایشگر نامعتبر است';
})();