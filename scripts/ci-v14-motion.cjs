const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const root='http://127.0.0.1:8080';
const keys=['hotel','daycare','grooming','monitoring'];
const checkAssets=async(page,kind)=>{
 for(const key of keys){
  const img=page.locator(`[data-facility="${key}"] img`);
  await img.scrollIntoViewIfNeeded();
  await page.waitForFunction(({key,kind})=>{const i=document.querySelector(`[data-facility="${key}"] img`);return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith(`/v15-${key}-${kind}.svg`)},{key,kind});
 }
};
const checkHover=async(page,card)=>{
 await card.scrollIntoViewIfNeeded();await page.mouse.move(0,0);
 await page.waitForFunction(()=>!document.querySelector('.v15-card:hover'));
 const before=await card.evaluate(e=>e.getBoundingClientRect().top);
 await card.hover();
 await page.waitForFunction(e=>{const t=getComputedStyle(e).transform;return t!=='none'&&new DOMMatrixReadOnly(t).m42<=-6},await card.elementHandle());
 assert(await card.evaluate(e=>e.getBoundingClientRect().top)<before-4,'Card must lift on hover');
 await page.mouse.move(0,0);
};
(async()=>{
 const browser=await chromium.launch();
 try{
  for(const [width,columns] of [[390,1],[768,2],[1440,4]]){
   const ctx=await browser.newContext({viewport:{width,height:900},reducedMotion:'no-preference'});
   try{
    const page=await ctx.newPage();const errors=[];page.on('pageerror',e=>errors.push(e.message));
    await page.goto(root,{waitUntil:'domcontentloaded'});
    assert(await page.locator('.v14-monitor').isVisible());
    assert(await page.locator('main').evaluate(e=>getComputedStyle(e).animationName.includes('v14-page-fade')),'Page entry animation missing');
    assert.equal(await page.locator('[data-v14-hero-toggle],[data-v14-motion-toggle]').count(),0);
    await page.waitForFunction(()=>{const i=document.querySelector('.v14-hero-art img');return i?.complete&&i.naturalWidth>0&&i.currentSrc.endsWith('/pawcare-illustration.svg')});
    assert.equal(await page.locator('.v15-facility-card').count(),4);
    assert.equal(await page.locator('.v15-facility-grid').evaluate(e=>getComputedStyle(e).gridTemplateColumns.split(' ').length),columns);
    assert.equal(await page.locator('#fasilitas img[src*="pawcare-facilities"]').count(),0);
    await checkAssets(page,'animated');
    if(width===1440){
     const card=page.locator('[data-facility="daycare"]');
     await card.scrollIntoViewIfNeeded();
     const img=card.locator('img');const first=await img.screenshot({animations:'allow'});await page.waitForTimeout(350);const second=await img.screenshot({animations:'allow'});assert(!first.equals(second),'Original Day Care art must animate');
     await checkHover(page,card);
     assert.equal(await page.locator('[data-facility="hotel"]').evaluate(e=>getComputedStyle(e).transform),'none');
    }
    await page.emulateMedia({reducedMotion:'reduce'});await checkAssets(page,'static');
    await page.waitForFunction(()=>document.querySelector('.v14-hero-art img')?.currentSrc.endsWith('/pawcare-illustration-static.svg'));
    assert.equal(await page.locator('main').evaluate(e=>getComputedStyle(e).animationDuration),'0s');
    await page.emulateMedia({reducedMotion:'no-preference'});await checkAssets(page,'animated');
    await page.getByRole('link',{name:'Lihat layanan dan harga',exact:true}).click();
    await page.waitForURL('**/layanan');assert(await page.locator('main').isVisible());
    const catalog=page.locator('.service-catalog-card.v15-card');assert(await catalog.count()>0,'Synthetic catalog missing');
    if(width===1440)await checkHover(page,catalog.first());
    assert(await catalog.first().locator('a.button').isVisible());
    await page.goBack();await page.waitForURL(root+'/');assert(await page.locator('.v14-monitor').isVisible());
    for(const url of ['/masuk','/daftar']){
     await page.goto(root+url,{waitUntil:'domcontentloaded'});
     assert.equal(await page.locator('#primary-navigation').getByRole('link',{name:'FAQ',exact:true}).count(),0);
     assert.equal(await page.locator('#primary-navigation').getByRole('link',{name:'Kontak',exact:true}).count(),0);
     assert.equal(await page.locator('footer').getByRole('link',{name:'FAQ',exact:true}).count(),1);
     assert.equal(await page.locator('footer').getByRole('link',{name:'Kontak',exact:true}).count(),1);
     for(const name of url==='/daftar'?['password','password_confirmation']:['password']){
      const password=page.locator(`input[name="${name}"]`);
      const visibility=password.locator('..').locator('.v14-password-toggle');
      await visibility.waitFor({state:'visible'});
      assert.equal(await visibility.textContent(),'');assert.equal(await visibility.locator('svg').count(),1);
      await password.fill('SyntheticPassword123');await visibility.click();assert.equal(await password.getAttribute('type'),'text');
      await visibility.click();assert.equal(await password.getAttribute('type'),'password');assert.equal(await password.inputValue(),'SyntheticPassword123');
     }
    }
    assert.deepEqual(errors,[]);
   }finally{await ctx.close()}
  }
 }finally{await browser.close()}
 console.log('V15 animated cards, hover, catalog, navigation and reduced motion passed.');
})().catch(e=>{console.error(e);process.exitCode=1});
