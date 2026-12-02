(() => {
  const toggle = document.querySelector('.menu-button');
  const nav = document.getElementById('primary-navigation');
  if (toggle && nav) {
    const close = () => { nav.classList.remove('open'); toggle.setAttribute('aria-expanded','false'); toggle.setAttribute('aria-label','Buka menu'); };
    document.addEventListener('keydown', event => {
      if (event.key === 'Escape' && nav.classList.contains('open')) { close(); toggle.focus(); }
    });
    document.addEventListener('click', event => {
      if (nav.classList.contains('open') && !nav.contains(event.target) && !toggle.contains(event.target)) close();
    });
  }
  document.querySelectorAll('.table-wrap, .services-table-wrap').forEach((element, index) => {
    const table = element.querySelector('table');
    if (!table) return;
    element.setAttribute('role','region');
    const heading = element.closest('section')?.querySelector('h2');
    if (heading) { if (!heading.id) heading.id = 'v7-table-title-' + index; element.setAttribute('aria-labelledby',heading.id); }
    else element.setAttribute('aria-label','Tabel data, dapat digulir');
    const update = () => { if (element.scrollWidth > element.clientWidth + 1) element.tabIndex = 0; else element.removeAttribute('tabindex'); };
    update(); if (typeof ResizeObserver !== 'undefined') new ResizeObserver(update).observe(element);
    table.querySelectorAll('thead th').forEach(th => { if (!th.hasAttribute('scope')) th.scope = 'col'; });
  });
})();
