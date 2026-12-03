const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const root='http://127.0.0.1:8080'; const id=fs.readFileSync('/tmp/pawcare-ci-booking-id','utf8');
 fs.mkdirSync('artifacts/browser',{recursive:true});
 for(const [label,width,height] of [['desktop',1440,1000],['mobile',390,844]]){
  for(const [role,email,path,pages] of [['admin','staff@pawcare.test','/admin/masuk',[['admin-dashboard','/admin/dashboard'],['monitoring',`/admin/booking/${id}`],['delivery','/admin/pengiriman-email'],['reports','/admin/laporan'],['business','/admin/pengaturan-bisnis']]],['customer','owner@pawcare.test','/masuk',[['customer-dashboard','/pelanggan/dashboard'],['reminders','/pelanggan/pengingat'],['notifications','/pelanggan/notifikasi'],['booking-detail',`/pelanggan/booking/${id}`],['home','/'],['services','/layanan']]]]){
   const context=await browser.newContext({viewport:{width,height}}); const page=await context.newPage();
   const response=await page.goto(root+path);assert.equal(response.status(),200);await page.locator('input[name=email]').fill(email);await page.locator('input[name=password]').fill('QA-password-123');
   await Promise.all([page.waitForNavigation(),page.locator('form').filter({has:page.locator('input[name=password]')}).locator('button[type=submit],button:not([type])').first().click()]);
   for(const [name,url] of pages){const r=await page.goto(root+url);assert.equal(r.status(),200,`${role} ${url}`);assert.equal(new URL(page.url()).pathname,url,`unexpected redirect ${url}`);await page.locator('main').waitFor();await page.screenshot({path:`artifacts/browser/${label}-${name}.png`,fullPage:true});
    if(name==='monitoring'){
     assert.equal(await page.locator('input[name=severity]').count(),3);
     assert.equal(await page.locator('input[name=appetite]').count(),4);
     const field=page.locator('.v8-observation-choice').first();assert((await field.boundingBox()).height>=44,'monitoring choice too small');
     await page.locator('input[name=severity][value=attention]').check();assert(await page.locator('#action_note').isVisible());assert(await page.locator('#action_note').evaluate(el=>el.required));
     await page.locator('input[name=severity][value=normal]').check();assert(!(await page.locator('#action_note').isVisible()));
     const overflow=await page.locator('.admin-booking-monitor-form').evaluate(el=>el.scrollWidth-el.clientWidth);assert(overflow<=2,'monitoring form overflows');
     const upload=page.locator('#monitor-photo');
     await upload.setInputFiles({name:'qa-monitoring.png',mimeType:'image/png',buffer:Buffer.from('iVBORw0KGgoAAAANSUhEUgAAAAEAAAABCAQAAAC1HAwCAAAAC0lEQVR42mP8/x8AAwMCAO+/l2sAAAAASUVORK5CYII=','base64')});
     assert.equal(await page.locator('#monitor-photo-name').textContent(),'qa-monitoring.png');
     const preview=page.locator('#monitor-preview');
     await preview.waitFor({state:'visible',timeout:10000});
     await page.waitForFunction(()=>{const img=document.querySelector('#monitor-preview');return img && !img.hidden && img.complete && img.naturalWidth>0 && img.naturalHeight>0;},null,{timeout:10000});
     assert(await preview.isVisible(),'Monitoring photo preview must be visible and decoded');
     await upload.setInputFiles([]);
     await preview.waitFor({state:'hidden',timeout:10000});
     assert.equal(await preview.getAttribute('src'),null,'Cleared photo must remove preview source');
     await page.screenshot({path:`artifacts/browser/${label}-monitoring-selected.png`,fullPage:true});
    }
   }
   await context.close();
  }
 }
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
