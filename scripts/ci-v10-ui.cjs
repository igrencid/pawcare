// Runs in isolated GitHub Actions MySQL environment; never submits production data.
const {chromium,firefox,webkit}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const root='http://127.0.0.1:8080';
const output='artifacts/browser';
const booking=fs.readFileSync('/tmp/pawcare-ci-booking-id','utf8').trim();
const publicPages=['/','/layanan','/masuk','/daftar','/lupa-kata-sandi','/admin/masuk','/informasi/faq','/informasi/kontak','/informasi/privasi','/informasi/ketentuan'];
const adminPages=['/admin/dashboard','/admin/booking',`/admin/booking/${booking}`,'/admin/booking/arsip','/admin/pembayaran','/admin/health-alert','/admin/layanan','/admin/layanan/create','/admin/pelanggan','/admin/pengelola','/admin/laporan','/admin/pengaturan-bisnis'];
const customerPages=['/','/pelanggan/dashboard','/pelanggan/hewan','/pelanggan/hewan/create','/pelanggan/booking','/pelanggan/booking/buat',`/pelanggan/booking/${booking}`,`/pelanggan/booking/${booking}/pembayaran`,'/pelanggan/notifikasi','/pelanggan/pengingat','/pelanggan/riwayat-layanan'];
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
      assert.equal(await page.locator('body').getAttribute('data-sidebar'),'compact');
      await desktop.click();assert.equal(await page.locator('body').getAttribute('data-sidebar'),'expanded');
      await desktop.click();assert(!(await nav.isVisible()),'Sidebar did not hide');
      await page.reload();assert.equal(await page.locator('body').getAttribute('data-sidebar'),'hidden');assert(!(await nav.isVisible()),'Hidden preference not restored');
      await desktop.click();assert(await nav.isVisible());assert.equal(await page.locator('body').getAttribute('data-sidebar'),'compact');
      const n=await nav.boundingBox();const m=await page.locator('main').boundingBox();assert(n.x+n.width<=m.x+2,'Sidebar overlaps main');
    }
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
        const sample=role==='public'?['/','/layanan','/masuk']:role==='admin'?['/admin/dashboard',`/admin/booking/${booking}`]:['/pelanggan/dashboard','/pelanggan/booking/buat','/pelanggan/pengingat'];
        for(const url of full?all:sample)await visit(page,url,name,width,role,full);
      }finally{await context.close()}
    }}}finally{await browser.close()}
  }
  console.log('V10 responsive and navigation checks passed. Axe findings require review.');
})().catch(e=>{console.error(e);process.exitCode=1;}).finally(()=>fs.writeFileSync(`${output}/v10-accessibility-report.json`,JSON.stringify(findings,null,2)));
