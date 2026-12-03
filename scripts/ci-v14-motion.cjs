const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const root='http://127.0.0.1:8080';
(async()=>{
 const browser=await chromium.launch();
 try{
  for(const [width,suffix] of [[390,'mobile'],[768,'tablet'],[1440,'animated']]){
   const ctx=await browser.newContext({viewport:{width,height:900},reducedMotion:'no-preference'});
   try{
    const page=await ctx.newPage();
    const errors=[];page.on('pageerror',e=>errors.push(e.message));
    await page.goto(root,{waitUntil:'domcontentloaded'});assert(await page.locator('.v14-monitor').isVisible());
    const hero=page.locator('.v14-hero-art img');
    await page.waitForFunction(()=>{const i=document.querySelector('.v14-hero-art img');return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith('/pawcare-illustration.svg')});
    const heroToggle=page.locator('[data-v14-hero-toggle]');
    await heroToggle.click();
    await page.waitForFunction(()=>document.querySelector('.v14-hero-art img')?.currentSrc.endsWith('/pawcare-illustration-static.svg'));
    await heroToggle.click();
    await page.waitForFunction(()=>document.querySelector('.v14-hero-art img')?.currentSrc.endsWith('/pawcare-illustration.svg'));
    assert(await page.locator('main').evaluate(e=>getComputedStyle(e).animationName.includes('v14-page-fade')),'Page entry animation missing');
    const image=page.locator('#fasilitas img');await image.scrollIntoViewIfNeeded();
    const expected=`pawcare-facilities-${suffix}.svg`;
    await page.waitForFunction(expected=>{const i=document.querySelector('#fasilitas img');return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith(expected)},expected);
    if(width===1440){const first=await image.screenshot({animations:'allow'});await page.waitForTimeout(350);const second=await image.screenshot({animations:'allow'});assert(!first.equals(second),'Facilities SVG must visibly animate');}
    const toggle=page.locator('[data-v14-motion-toggle]');await toggle.waitFor({state:'visible'});
    await toggle.click();assert.equal(await toggle.getAttribute('aria-pressed'),'true');
    await page.waitForFunction(()=>{const i=document.querySelector('#fasilitas img');return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith('-static.svg')});
    await toggle.click();await page.waitForFunction(expected=>{const i=document.querySelector('#fasilitas img');return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith(expected)},expected);
    await page.emulateMedia({reducedMotion:'reduce'});await toggle.waitFor({state:'hidden'});
    await page.waitForFunction(()=>{const i=document.querySelector('#fasilitas img');return i?.complete&&i.currentSrc.endsWith('-static.svg')});
    assert.equal(await page.locator('main').evaluate(e=>getComputedStyle(e).animationDuration),'0s');
    await page.emulateMedia({reducedMotion:'no-preference'});
    await page.getByRole('link',{name:'Lihat layanan dan harga',exact:true}).click();
    await page.waitForURL('**/layanan');assert(await page.locator('main').isVisible());
    await page.goBack();await page.waitForURL(root+'/');assert(await page.locator('.v14-monitor').isVisible());
    await page.goto(root+'/masuk',{waitUntil:'domcontentloaded'});const password=page.locator('input[name=password]');const visibility=page.locator('.v14-password-toggle');await visibility.click();assert.equal(await password.getAttribute('type'),'text');await visibility.click();assert.equal(await password.getAttribute('type'),'password');
    assert.deepEqual(errors,[]);
   }finally{await ctx.close()}
  }
 }finally{await browser.close()}
 console.log('V14 motion, asset switching, native navigation and reduced motion passed.');
})().catch(e=>{console.error(e);process.exitCode=1});
