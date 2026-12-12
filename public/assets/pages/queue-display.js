(()=>{'use strict';
const root=document.getElementById('queue'), status=document.getElementById('connection');
const token=location.hash.slice(1);
let data=null,index=0,slideTimer=null,stopped=false,lastRender='';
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
function scheduleSlide(){clearTimeout(slideTimer);if(!data||!['slide','hybrid'].includes(data.mode))return;slideTimer=setTimeout(()=>{index=(index+1)%Math.max(1,data.groups.length+(data.mode==='hybrid'?1:0));render();scheduleSlide();},data.slide_seconds*1000);}
async function poll(){
 if(stopped)return;
 const controller=new AbortController(),timeout=setTimeout(()=>controller.abort(),10000);
 try{const response=await fetch(root.dataset.endpoint,{headers:{'X-Display-Token':token},cache:'no-store',signal:controller.signal});if(response.status===403){stopped=true;clearTimeout(slideTimer);data=null;root.replaceChildren();status.textContent='دسترسی نمایشگر نامعتبر یا ابطال شده';return;}if(!response.ok)throw Error('network');const next=await response.json();const changed=!data||data.mode!==next.mode||data.slide_seconds!==next.slide_seconds;data=next;document.getElementById('display-title').textContent=data.title;status.textContent='متصل — آخرین دریافت '+new Date().toLocaleTimeString('fa-IR');render();if(changed)scheduleSlide();}
 catch(e){status.textContent='ارتباط قطع است؛ اطلاعات ممکن است قدیمی باشد';}
 finally{clearTimeout(timeout);if(!stopped)setTimeout(poll,(data?.refresh_seconds||5)*1000);}
}
document.getElementById('fullscreen').addEventListener('click',()=>document.documentElement.requestFullscreen?.().catch(()=>{}));
function clock(){document.getElementById('clock').textContent=new Date().toLocaleString('fa-IR-u-ca-persian',{timeZone:'Asia/Tehran'});}clock();setInterval(clock,1000);
if(/^[a-f0-9]{64}$/.test(token))poll();else status.textContent='کلید نمایشگر نامعتبر است';
})();