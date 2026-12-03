/* Desktop sidebar preference is local to this browser; mobile keeps V10 menu behavior. */
(() => {
  const button = document.querySelector('.v11-desktop-toggle');
  const body = document.body;
  if (!button) return;
  const key = 'pawcare-v11-sidebar-' + body.dataset.workspace;
  const modes = ['compact','expanded','hidden'];
  const labels = {compact:'Ikon',expanded:'Terbuka',hidden:'Tersembunyi'};
  let mode = 'compact';
  try { const stored=localStorage.getItem(key); if(modes.includes(stored)) mode=stored; } catch (_) {}
  const apply = () => {
    body.dataset.sidebar=mode;
    button.setAttribute('aria-expanded',String(mode!=='hidden'));
    button.setAttribute('aria-label',`Sidebar: ${labels[mode]}. Klik untuk mengubah tampilan.`);
    button.title=`Sidebar: ${labels[mode]}. Klik untuk mengubah tampilan.`;
    button.querySelector('.v11-toggle-label').textContent=labels[mode];
  };
  button.addEventListener('click',()=>{
    mode=modes[(modes.indexOf(mode)+1)%modes.length]; apply();
    try {localStorage.setItem(key,mode);} catch (_) {}
  });
  apply();
})();
