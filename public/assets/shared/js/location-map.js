(() => {
  'use strict';
  function enhance(scope=document){
  for (const root of scope.querySelectorAll('[data-location-map]')) {
    if(root.dataset.locationMapBound==='1')continue;
    root.dataset.locationMapBound='1';
    const form = root.closest('form');
    const lat = form?.elements.namedItem('public_profile[latitude]');
    const lon = form?.elements.namedItem('public_profile[longitude]');
    const frame = root.querySelector('iframe');
    const status = root.querySelector('[data-map-status]');
    const read = () => {
      const a = lat ? lat.value : root.dataset.lat;
      const b = lon ? lon.value : root.dataset.lon;
      if (!a || !b || !Number.isFinite(Number(a)) || !Number.isFinite(Number(b)) || Math.abs(Number(a)) > 90 || Math.abs(Number(b)) > 180) return null;
      return [Number(a), Number(b)];
    };
    const show = () => {
      const point = read();
      if (!point) { frame.removeAttribute('src'); frame.hidden = true; status.textContent = 'مختصات معتبر وارد کنید.'; return; }
      const [a,b] = point;
      const bbox = [Math.max(-180,b-.012),Math.max(-85,a-.008),Math.min(180,b+.012),Math.min(85,a+.008)];
      if (Math.abs(a)>85) { status.textContent='نمایش این موقعیت در نقشه ممکن نیست.'; frame.hidden=true; frame.removeAttribute('src'); return; }
      const url = new URL('https://www.openstreetmap.org/export/embed.html');
      url.searchParams.set('bbox',bbox.join(','));
      url.searchParams.set('layer','mapnik');
      url.searchParams.set('marker',point.join(','));
      frame.src = url.href; frame.hidden = false;
      status.textContent = 'نقشه قابل بزرگ‌نمایی و جابه‌جایی است.';
    };
    root.querySelector('button').addEventListener('click',show);
    for(const field of [lat,lon]) field?.addEventListener('input',()=>{frame.hidden=true;frame.removeAttribute('src');status.textContent='برای نمایش موقعیت جدید، دکمه نقشه را بزنید.';});
  }
  }
  window.queueLocationMapEnhance=enhance;
  enhance();
})();
