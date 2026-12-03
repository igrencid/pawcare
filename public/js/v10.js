/* Presentation only: no changes to requests or delivery logic. */
(() => {
  const toggle = document.querySelector('.v10-menu-toggle');
  const nav = document.getElementById('primary-navigation');
  if (toggle && nav) {
    const close = () => { nav.classList.remove('open'); toggle.setAttribute('aria-expanded','false'); toggle.setAttribute('aria-label','Buka menu'); };
    toggle.addEventListener('click', () => {
      const open = nav.classList.toggle('open');
      toggle.setAttribute('aria-expanded', String(open));
      toggle.setAttribute('aria-label',open?'Tutup menu':'Buka menu');
      if(open) nav.querySelector('a')?.focus();
    });
    const breakpoint = matchMedia(document.body.classList.contains('v7-portal')?'(min-width:1100px)':'(min-width:901px)');
    breakpoint.addEventListener?.('change', close);
  }
  const validation = document.getElementById('v10-validation-summary');
  if (validation) validation.focus({preventScroll:true});
  document.querySelectorAll('.v9-table-scroll').forEach((el,i) => {
    el.setAttribute('role','region'); el.setAttribute('aria-label','Tabel data, dapat digulir');
    const update=()=>{if(el.scrollWidth>el.clientWidth+1)el.tabIndex=0;else el.removeAttribute('tabindex');};
    update(); if(typeof ResizeObserver!=='undefined')new ResizeObserver(update).observe(el);
    el.querySelectorAll('thead th').forEach(th=>{if(!th.hasAttribute('scope'))th.scope='col';});
  });
})();
