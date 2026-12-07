// Runs in isolated GitHub Actions MySQL environment; never submits production data.
const {chromium,firefox,webkit}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const root='http://127.0.0.1:8080';
const output='artifacts/browser';
const booking=fs.readFileSync('/tmp/pawcare-ci-booking-id','utf8').trim();
const ids=JSON.parse(fs.readFileSync('/tmp/pawcare-ci-ui-ids.json','utf8'));
const publicPages=['/','/layanan','/masuk','/daftar','/lupa-kata-sandi','/atur-kata-sandi/qa-token','/admin/masuk','/informasi/faq','/informasi/kontak','/informasi/privasi','/informasi/ketentuan'];
const adminPages=['/admin/dashboard','/admin/booking',`/admin/booking/${booking}`,'/admin/booking/arsip','/admin/pembayaran','/admin/health-alert','/admin/layanan','/admin/layanan/create',`/admin/layanan/${ids.service}/edit`,'/admin/pelanggan',`/admin/pelanggan/${ids.customer}`,'/admin/pengiriman-email','/admin/pengelola','/admin/laporan','/admin/pengaturan-bisnis','/admin/fasilitas','/admin/kalender','/admin/audit-bisnis'];
const customerPages=['/','/pelanggan/dashboard','/pelanggan/hewan','/pelanggan/hewan/create',`/pelanggan/hewan/${ids.pet}/edit`,'/pelanggan/booking','/pelanggan/booking/buat',`/pelanggan/booking/${booking}`,`/pelanggan/booking/${booking}/pembayaran`,'/pelanggan/notifikasi','/pelanggan/pengingat','/pelanggan/riwayat-layanan'];
const findings=[];
async function visit(page,url,engine,width,role,axe){
  const response=await page.goto(root+url,{waitUntil:'domcontentloaded'});
  assert.equal(response?.status(),200,`${engine} ${width}: ${url}`);
  assert.equal(new URL(page.url()).pathname,url,`Unexpected redirect: ${url}`);
  await page.locator('main').waitFor();
  const styles=page.locator('link[href*="v10.css"]');
  if(url!=='/admin/masuk'){
    assert.equal(await styles.count(),1,`V10 CSS missing: ${url}`);
    await page.waitForFunction(()=>getComputedStyle(document.documentElement).getPropertyValue('--pc-primary').trim()==='#285f4d');
  }
  if(role==='public' && url==='/'){
    await page.locator('#fasilitas img').first().scrollIntoViewIfNeeded();
    await page.locator('#fasilitas img').first().waitFor({state:'visible'});
    assert.equal(await page.locator('.v13-service').count(),0);
    assert.equal(await page.locator('#fasilitas .v15-facility-card').count(),4);
    await page.waitForFunction(()=>{const i=document.querySelector('#fasilitas img');return i && i.complete && i.naturalWidth>0;});
    assert(await page.getByRole('link',{name:'Lihat layanan dan harga',exact:true}).isVisible());
  }
  assert.equal(await page.locator('link[href*="v14.css"]').count(),1,`V14 stylesheet missing: ${url}`);
  const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-document.documentElement.clientWidth);
  assert(overflow<=2,`Page overflow ${overflow}px: ${engine} ${width} ${url}`);
  if(url!=='/admin/masuk'&&role!=='public'){
    const toggle=page.locator('.v10-menu-toggle');const nav=page.locator('#primary-navigation');
    if(width<1100){
      assert(await toggle.isVisible(),'Mobile menu not visible');
      assert(!(await nav.isVisible()),'Mobile navigation should initially be closed');
      await toggle.click();assert(await nav.isVisible());assert.equal(await toggle.getAttribute('aria-expanded'),'true');
      await page.keyboard.press('Escape');assert(!(await nav.isVisible()));assert.equal(await toggle.getAttribute('aria-expanded'),'false');
    }else{
      assert(await nav.isVisible(),'Desktop sidebar hidden');assert(!(await toggle.isVisible()),'Mobile toggle should be hidden on desktop');
      const desktop=page.locator('.v11-desktop-toggle');assert(await desktop.isVisible(),'Desktop sidebar toggle missing');
      const checkMode=async(mode)=>{
        await page.waitForFunction(expected=>{
          const body=document.body, nav=document.querySelector('#primary-navigation'), main=document.querySelector('main');
          if(body.dataset.sidebar!==expected || !nav || !main)return false;
          const n=nav.getBoundingClientRect(),m=main.getBoundingClientRect();
          const width=expected==='compact'?76:expected==='expanded'?236:0;
          return Math.abs(n.width-width)<=2 && m.left>=width-2 && m.right<=document.documentElement.clientWidth+2 && document.documentElement.scrollWidth<=document.documentElement.clientWidth+2;
        },mode,{timeout:5000}).catch(async error=>{
          const geometry=await page.evaluate(()=>{const n=document.querySelector('#primary-navigation').getBoundingClientRect(),m=document.querySelector('main').getBoundingClientRect();return {mode:document.body.dataset.sidebar,navX:n.x,navWidth:n.width,mainX:m.x,mainWidth:m.width,viewport:document.documentElement.clientWidth,scrollWidth:document.documentElement.scrollWidth};});
          throw new Error(`${engine} ${width}px ${url}: sidebar ${mode} geometry ${JSON.stringify(geometry)}`,{cause:error});
        });
        assert.equal(await nav.isVisible(),mode!=='hidden');
      };
      await checkMode('compact');
      await desktop.click();await checkMode('expanded');
      await desktop.click();await checkMode('hidden');
      await page.reload();await checkMode('hidden');
      await desktop.click();await checkMode('compact');
    }
  }
  // V12: inspect text wrapping and filter alignment, not just viewport overflow.
  if(role==='admin' && ['/admin/layanan','/admin/laporan'].includes(url)){
    const result=await page.evaluate(()=>{
      const filter=document.querySelector('.v12-filter,.services-page .v7-filter');
      const fields=[...filter.querySelectorAll('input,select,button[type=submit]')].map(e=>e.getBoundingClientRect());
      const wrap=document.querySelector('.services-table-wrap,.v12-report-table');
      const tokens=[...wrap.querySelectorAll('.v12-money,.services-status,.services-link,.services-delete')];
      const bad=tokens.filter(e=>{const r=document.createRange();r.selectNodeContents(e);return r.getClientRects().length!==1 || (e.scrollWidth>e.clientWidth+2 && getComputedStyle(e).display!=='inline');}).map(e=>e.textContent.trim());
      return {bad, aligned:fields.every(e=>Math.abs(e.bottom-fields[0].bottom)<=2), wrapRight:wrap.getBoundingClientRect().right, viewport:document.documentElement.clientWidth};
    });
    assert.deepEqual(result.bad,[],`Wrapped money/status/action: ${engine} ${width} ${url}`);
    if(width>=1440)assert(result.aligned,`Misaligned filter: ${engine} ${width} ${url}`);
    assert(result.wrapRight<=result.viewport+2,`Table escapes viewport: ${url}`);
  }
  // Report full axe findings for human review, rather than falsely declaring WCAG compliance.
  if(axe){await page.addScriptTag({path:require.resolve('axe-core/axe.min.js')});const result=await page.evaluate(async()=>{const r=await window.axe.run(document,{runOnly:{type:'tag',values:['wcag2a','wcag2aa','wcag21a','wcag21aa','wcag22aa']}});return r.violations.map(v=>({id:v.id,impact:v.impact,description:v.description,nodes:v.nodes.map(n=>({target:n.target,summary:n.failureSummary}))}));});findings.push({engine,width,url,violations:result});}
  if(axe || [320,1440].includes(width))await page.screenshot({path:`${output}/v10-${engine}-${width}-${url.replace(/[^a-z0-9]+/gi,'-')||'home'}.png`,fullPage:true,animations:'disabled'});
}
async function login(page,role){
  await page.goto(root+(role==='admin'?'/admin/masuk':'/masuk'));
  await page.locator('input[name=email]').fill(role==='admin'?'staff@pawcare.test':'owner@pawcare.test');
  await page.locator('input[name=password]').fill('QA-password-123');
  await Promise.all([page.waitForNavigation(),page.locator('form').filter({has:page.locator('input[name=password]')}).locator('button[type=submit],button:not([type])').first().click()]);
}
(async()=>{
  fs.mkdirSync(output,{recursive:true});
  // Reuse isolated test sessions across engines to avoid hitting the production login rate limiter.
  const sessions={};const seedBrowser=await chromium.launch({headless:true});
  try{for(const role of ['admin','customer']){const context=await seedBrowser.newContext();try{await login(await context.newPage(),role);sessions[role]=await context.storageState();}finally{await context.close();}}}finally{await seedBrowser.close();}
  for(const [name,type,widths] of [['chromium',chromium,[320,390,768,1024,1100,1440,1920]],['firefox',firefox,[390,1440]],['webkit',webkit,[390,1440]]]){
    const browser=await type.launch({headless:true});
    try{for(const width of widths){for(const role of ['public','admin','customer']){
      const context=await browser.newContext({viewport:{width,height:width<600?844:1000},reducedMotion:'reduce',...(sessions[role]?{storageState:sessions[role]}:{})});
      try{const page=await context.newPage();
        const full=name==='chromium'&&[320,1440].includes(width);
        const all=role==='public'?publicPages:role==='admin'?adminPages:customerPages;
        const sample=role==='public'?['/','/layanan','/masuk']:role==='admin'?['/admin/dashboard',`/admin/booking/${booking}`,'/admin/layanan','/admin/laporan']:['/pelanggan/dashboard','/pelanggan/booking/buat','/pelanggan/pengingat'];
        for(const url of full?all:sample)await visit(page,url,name,width,role,full);
      }finally{await context.close()}
    }}}finally{await browser.close()}
  }
  console.log('V10 responsive and navigation checks passed. Axe findings require review.');
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(()=>fs.writeFileSync(`${output}/v10-accessibility-report.json`,JSON.stringify(findings,null,2)));
