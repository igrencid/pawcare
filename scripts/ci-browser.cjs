const { chromium } = require('playwright');
const fs = require('fs');
const assert = require('node:assert/strict');
(async()=>{
 const browser=await chromium.launch({headless:true});
 const root='http://127.0.0.1:8080'; const id=fs.readFileSync('/tmp/pawcare-ci-booking-id','utf8');
 fs.mkdirSync('artifacts/browser',{recursive:true});
 for(const [label,width,height] of [['desktop',1440,1000],['mobile',390,844]]){
  for(const [role,email,path,pages] of [['admin','staff@pawcare.test','/admin/masuk',[['monitoring',`/admin/booking/${id}`],['delivery','/admin/pengiriman-email']]],['customer','owner@pawcare.test','/masuk',[['reminders','/pelanggan/pengingat'],['notifications','/pelanggan/notifikasi']]]]){
   const context=await browser.newContext({viewport:{width,height}}); const page=await context.newPage();
   const response=await page.goto(root+path);assert.equal(response.status(),200);await page.locator('input[name=email]').fill(email);await page.locator('input[name=password]').fill('QA-password-123');
   await Promise.all([page.waitForNavigation(),page.locator('form').filter({has:page.locator('input[name=password]')}).locator('button[type=submit],button:not([type])').first().click()]);
   for(const [name,url] of pages){const r=await page.goto(root+url);assert.equal(r.status(),200,`${role} ${url}`);assert.equal(new URL(page.url()).pathname,url,`unexpected redirect ${url}`);await page.locator('main').waitFor();await page.screenshot({path:`artifacts/browser/${label}-${name}.png`,fullPage:true});
    if(name==='monitoring'){assert(await page.locator('input[name=severity]').count()===3);const field=page.locator('select[name=appetite]');assert((await field.boundingBox()).height>=40,'monitoring select too small');}
   }
   await context.close();
  }
 }
 await browser.close();
})().catch(e=>{console.error(e);process.exit(1)});
