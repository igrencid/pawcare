/* Enhancement only. Never hide content while awaiting JS or intercept navigation. */
(() => {
  // Optional hosted typeface, after the local styles have applied; fall back to system sans.
  if (!navigator.connection?.saveData) {
    const font = document.createElement('link');
    font.rel = 'stylesheet';
    font.href = 'https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap';
    document.head.append(font);
  }
  document.querySelectorAll('.auth-card input[type=password],.narrow-card input[type=password],.v14-admin-login input[type=password]').forEach((input,index) => {
    if (!input.id) input.id = `v14-password-${index}`;
    const wrap = document.createElement('span'); wrap.className='v14-password-wrap';
    const button = document.createElement('button'); button.type='button'; button.className='v14-password-toggle';
    button.textContent='Tampilkan'; button.setAttribute('aria-label','Tampilkan kata sandi'); button.setAttribute('aria-controls',input.id);
    const implicitLabel=input.closest('label');
    if (implicitLabel) {
      wrap.classList.add('v14-password-field');
      implicitLabel.before(wrap); wrap.append(implicitLabel,button);
    } else { input.before(wrap); wrap.append(input,button); }
    button.addEventListener('click',event=>{
      event.preventDefault();
      const show=input.type==='password'; input.type=show?'text':'password';
      button.textContent=show?'Sembunyikan':'Tampilkan'; button.setAttribute('aria-label',show?'Sembunyikan kata sandi':'Tampilkan kata sandi');
    });
  });
  const motion = matchMedia('(prefers-reduced-motion: reduce)');
  const heroToggle = document.querySelector('[data-v14-hero-toggle]');
  const heroSource = document.querySelector('.v14-hero-art source');
  if (heroToggle && heroSource) {
    let heroPaused = false;
    const updateHero = () => {
      heroSource.media = heroPaused ? 'all' : '(prefers-reduced-motion: reduce)';
      heroToggle.hidden = motion.matches;
      heroToggle.setAttribute('aria-pressed', String(heroPaused));
      heroToggle.textContent = heroPaused ? 'Putar animasi' : 'Jeda animasi';
    };
    heroToggle.addEventListener('click', () => { heroPaused = !heroPaused; updateHero(); });
    motion.addEventListener?.('change', updateHero);
    updateHero();
  }
  const toggle = document.querySelector('[data-v14-motion-toggle]');
  const picture = document.querySelector('#fasilitas picture');
  if (toggle && picture) {
    const sources = [...picture.querySelectorAll('source')].filter(s => s.media.includes('prefers-reduced-motion'));
    const media = sources.map(s => s.media);
    let paused = false;
    const apply = () => {
      sources.forEach((s,i) => { s.media = paused ? media[i].replace(/\s+and\s+\(prefers-reduced-motion: reduce\)/,'').replace(' and (prefers-reduced-motion: reduce)','').replace('(prefers-reduced-motion: reduce)','all') : media[i]; });
      toggle.hidden = motion.matches;
      toggle.setAttribute('aria-pressed',String(paused));
      toggle.textContent = paused ? 'Putar animasi' : 'Jeda animasi';
    };
    toggle.addEventListener('click', () => { paused = !paused; apply(); });
    motion.addEventListener?.('change', apply); apply();
  }
  if (matchMedia('(prefers-reduced-motion: reduce)').matches || !('IntersectionObserver' in window)) return;
  const observer = new IntersectionObserver(entries => {
    for (const entry of entries) if (entry.isIntersecting) {
      entry.target.classList.add('v14-reveal'); observer.unobserve(entry.target);
    }
  }, {threshold: 0.12});
  document.querySelectorAll('.v13-home .v13-section,.v13-home .v14-final-cta').forEach(el => {
    if (el.getBoundingClientRect().top > innerHeight) observer.observe(el);
  });
})();
