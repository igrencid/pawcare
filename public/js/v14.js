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
    const eye = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M2 12s3.6-7 10-7 10 7 10 7-3.6 7-10 7S2 12 2 12Z"/><circle cx="12" cy="12" r="3"/></svg>';
    const eyeOff = '<svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true" focusable="false"><path d="M3 3l18 18M10.6 10.6a2 2 0 0 0 2.8 2.8M9 5.4A11 11 0 0 1 12 5c6.4 0 10 7 10 7a17 17 0 0 1-3 3.8M6.2 6.2C3.6 8.4 2 12 2 12s3.6 7 10 7a11 11 0 0 0 4.1-.8"/></svg>';
    const confirmation = input.name === 'password_confirmation';
    const render = show => {
      button.innerHTML = show ? eyeOff : eye;
      const label = `${show ? 'Sembunyikan' : 'Tampilkan'} ${confirmation ? 'ulangan kata sandi' : 'kata sandi'}`;
      button.setAttribute('aria-label',label); button.title=label;
    };
    button.setAttribute('aria-controls',input.id); render(false);
    const implicitLabel=input.closest('label');
    if (implicitLabel) {
      const field=document.createElement('div'); field.className='v14-password-field';
      implicitLabel.before(field); field.append(implicitLabel,wrap);
      implicitLabel.htmlFor=input.id;
      const help=implicitLabel.querySelector('small');
      wrap.append(input,button);
      if(help){help.id=`${input.id}-help`;input.setAttribute('aria-describedby',help.id);field.append(help);}
    } else { input.before(wrap); wrap.append(input,button); }
    button.addEventListener('click',event=>{
      event.preventDefault();
      const show=input.type==='password'; input.type=show?'text':'password'; render(show);
    });
  });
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
