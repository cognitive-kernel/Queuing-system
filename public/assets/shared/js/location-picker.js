(() => {
  'use strict';
  function enhance(scope=document){
  const root = scope.querySelector('[data-map-picker]');
  if (root?.dataset.locationPickerBound==='1')return;
  if (!root) return;
  const form = root.closest('form');
  const lat = form.elements.namedItem('public_profile[latitude]');
  const lon = form.elements.namedItem('public_profile[longitude]');
  if (!lat || !lon) return;
  root.dataset.locationPickerBound='1';
  const canvas = root.querySelector('canvas');
  const ctx = canvas.getContext('2d');
  if (!ctx) return;
  let zoom = 12, center = [35.6892,51.389], generation = 0;
  const clamp = (n,min,max) => Math.min(max,Math.max(min,n));
  const project = ([a,b]) => {
    const size = 256 * 2 ** zoom;
    const rad = clamp(a,-85.051128,85.051128)*Math.PI/180;
    return [(b+180)/360*size,(1-Math.asinh(Math.tan(rad))/Math.PI)/2*size];
  };
  const inverse = ([x,y]) => {
    const size = 256*2**zoom;
    return [Math.atan(Math.sinh(Math.PI*(1-2*clamp(y,0,size)/size)))*180/Math.PI,((x/size*360)%360+360)%360-180];
  };
  const selected = () => lat.value !== '' && lon.value !== '' && Number.isFinite(+lat.value) && Number.isFinite(+lon.value) && Math.abs(+lat.value)<=85 && Math.abs(+lon.value)<=180 ? [+lat.value,+lon.value] : null;
  const draw = () => {
    const version = ++generation, [cx,cy] = project(center), left=cx-canvas.width/2, top=cy-canvas.height/2;
    ctx.fillStyle='#e2e8f0';ctx.fillRect(0,0,canvas.width,canvas.height);
    const marker = () => {
      const point=selected();if(!point)return;
      const [x,y]=project(point);ctx.fillStyle='#b91c1c';ctx.beginPath();ctx.arc(x-left,y-top,7,0,2*Math.PI);ctx.fill();
    };
    const n=2**zoom;
    for(let x=Math.floor(left/256);x<=Math.floor((left+canvas.width)/256);x++){
      for(let y=Math.floor(top/256);y<=Math.floor((top+canvas.height)/256);y++){
        if(y<0||y>=n)continue;
        const img=new Image();
        img.onload=()=>{if(version!==generation)return;ctx.drawImage(img,x*256-left,y*256-top,256,256);marker();};
        img.onerror=()=>{if(version===generation)root.closest('[data-location-map]').querySelector('[data-map-status]').textContent='بخشی از نقشه در دسترس نیست؛ مختصات را دستی وارد کنید.';};
        img.src='https://tile.openstreetmap.org/'+zoom+'/'+((x%n+n)%n)+'/'+y+'.png';
      }
    }
    marker();
  };
  const open = root.closest('[data-location-map]').querySelector('button');
  open.addEventListener('click',()=>{root.hidden=false;center=selected()||center;draw();});
  root.querySelectorAll('[data-map-pan]').forEach(button=>button.addEventListener('click',()=>{
    const [x,y]=project(center), d=button.dataset.mapPan;
    center=inverse([x+(d==='east'?128:d==='west'?-128:0),y+(d==='south'?128:d==='north'?-128:0)]);draw();
  }));
  root.querySelectorAll('[data-map-zoom]').forEach(button=>button.addEventListener('click',()=>{zoom=clamp(zoom+Number(button.dataset.mapZoom),3,18);draw();}));
  canvas.addEventListener('click',event=>{
    const rect=canvas.getBoundingClientRect(), [x,y]=project(center);
    const point=inverse([x-canvas.width/2+(event.clientX-rect.left)*canvas.width/rect.width,y-canvas.height/2+(event.clientY-rect.top)*canvas.height/rect.height]);
    lat.value=point[0].toFixed(6);lon.value=point[1].toFixed(6);draw();
    root.closest('[data-location-map]').querySelector('[data-map-status]').textContent='موقعیت انتخاب شد؛ برای ثبت، مشخصات را ذخیره کنید.';
  });
  }
  window.queueLocationPickerEnhance=enhance;
  enhance();
})();
