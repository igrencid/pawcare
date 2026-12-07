// Uses only the CI MySQL synthetic database and local HTTP server.
const {chromium}=require('playwright');
const assert=require('node:assert/strict');
const fs=require('node:fs');
const root='http://127.0.0.1:8080';
(async()=>{
  const browser=await chromium.launch();
  try {
    const ctx=await browser.newContext({viewport:{width:1440,height:1000},reducedMotion:'reduce'});
    const page=await ctx.newPage();const errors=[];
    page.on('pageerror',error=>errors.push(error.message));
    await page.goto(root+'/admin/masuk');
    await page.locator('input[name=email]').fill('staff@pawcare.test');
    await page.locator('input[name=password]').fill('QA-password-123');
    await Promise.all([page.waitForNavigation(),page.locator('form').filter({has:page.locator('input[name=password]')}).locator('button[type=submit],button:not([type])').first().click()]);
    const visit=async(path)=>{const response=await page.goto(root+path);assert.equal(response.status(),200,path);assert.equal(new URL(page.url()).pathname,path.split('?')[0]);};
    await visit('/admin/fasilitas');
    const add=page.locator('details.v18-record').first();
    await add.locator('summary').click();
    await add.locator('input[name=name]').fill('V18 QA Area Bermain');
    await add.locator('textarea[name=description]').fill('Data sintetis untuk pengujian');
    await Promise.all([page.waitForNavigation(),add.getByRole('button',{name:'Tambah fasilitas'}).click()]);
    assert(await page.locator('summary').filter({hasText:'V18 QA Area Bermain'}).isVisible());
    await visit('/admin/fasilitas?q=V18%20QA');
    assert.equal(await page.locator('.v18-records details').count(),1);
    fs.mkdirSync('artifacts/browser',{recursive:true});
    for(const width of [320,390,768,1440]){
      await page.setViewportSize({width,height:900});
      await visit('/admin/layanan/create');
      await page.locator('#jenis').selectOption('pet_hotel');
      await page.locator('#nama').fill('V18 QA VIP Suite');
      await page.locator('#tarif').fill('Rp 150.000,00');
      await page.locator('#deskripsi').fill('Paket sintetis');
      await page.locator('#facility-search').fill('V18 QA');
      const row=page.locator('[data-facility-row]').filter({hasText:'V18 QA Area Bermain'});
      assert(await row.isVisible());
      assert(await row.locator('input[type=number]').isDisabled());
      await row.locator('input[type=checkbox]').check();
      assert(await row.locator('input[type=number]').isEnabled());
      await row.locator('input[type=number]').fill('3');
      await page.locator('input[name="capabilities[]"][value="premium_health"]').check();
      assert.equal(await page.locator('#v18-preview-name').textContent(),'V18 QA VIP Suite');
      assert.equal(await page.locator('#v18-preview-price').textContent(),'Rp 150.000');
      await page.locator('#jenis').selectOption('grooming');
      assert(!(await page.locator('#v17-digital-benefits').isVisible()));
      assert(await page.locator('#kapasitas').isDisabled());
      assert(await page.locator('#durasi').isVisible());
      await page.locator('#jenis').selectOption('pet_hotel');
      assert(await page.locator('#v17-digital-benefits').isVisible());
      assert(await page.locator('#durasi').isDisabled());
      await page.locator('#facility-search').fill('no-result-v18');
      assert(await page.locator('[data-facility-no-results]').isVisible());
      await page.locator('#facility-search').clear();
      assert(await row.locator('input[type=checkbox]').isChecked());
      const border=await page.locator('#v17-digital-benefits').evaluate(e=>getComputedStyle(e).borderTopWidth);
      assert.equal(border,'0px','Browser default fieldset border returned');
      const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-document.documentElement.clientWidth);
      assert(overflow<=2,`V18 service form overflow ${overflow}px at ${width}`);
      await page.locator('.v18-benefits').screenshot({path:`artifacts/browser/v18-benefits-${width}.png`,animations:'disabled'});
      if(width===1440){
        await page.locator('input[name=gambar][value="hotel-vip.svg"]').check();
        await Promise.all([page.waitForNavigation(),page.getByRole('button',{name:'Simpan layanan',exact:true}).click()]);
        assert.equal(new URL(page.url()).pathname,'/admin/layanan');
        assert(await page.getByText('V18 QA VIP Suite',{exact:true}).isVisible());
        await visit('/layanan');
        const card=page.locator('.service-catalog-card').filter({hasText:'V18 QA VIP Suite'});
        assert(await card.getByText('V18 QA Area Bermain',{exact:false}).isVisible());
        assert(await card.getByText('Health Alert premium',{exact:false}).isVisible());
      }
      for(const path of ['/admin/fasilitas','/admin/pengaturan-bisnis','/admin/kalender','/admin/audit-bisnis','/admin/dashboard','/admin/laporan']){
        await visit(path);
        const overflow=await page.evaluate(()=>document.documentElement.scrollWidth-document.documentElement.clientWidth);
        assert(overflow<=2,`V18 overflow ${overflow}px ${path} at ${width}`);
        if(width===320||width===1440)await page.screenshot({path:`artifacts/browser/v18-${width}-${path.replace(/[^a-z0-9]/g,'-')}.png`,fullPage:true,animations:'disabled'});
      }
      await visit('/admin/kalender');
      await page.getByRole('link',{name:'Bulan berikutnya'}).click();
      assert(await page.locator('.v18-calendar a[aria-current=date]').isVisible());
    }
    await visit('/admin/layanan/create');
    await page.locator('#jenis').selectOption('pet_hotel');
    await page.locator('#nama').fill('V18 QA Day Care');
    await page.locator('#tarif').fill('75000');
    await page.locator('input[name=gambar][value="daycare.svg"]').check();
    await Promise.all([page.waitForNavigation(),page.getByRole('button',{name:'Simpan layanan',exact:true}).click()]);
    assert.equal(new URL(page.url()).pathname,'/admin/layanan');
    const customerContext=await browser.newContext({viewport:{width:390,height:844},reducedMotion:'reduce'});
    const customerPage=await customerContext.newPage();
    customerPage.on('pageerror',error=>errors.push(error.message));
    await customerPage.goto(root+'/masuk');
    await customerPage.locator('input[name=email]').fill('owner@pawcare.test');
    await customerPage.locator('input[name=password]').fill('QA-password-123');
    await Promise.all([customerPage.waitForNavigation(),customerPage.locator('form').filter({has:customerPage.locator('input[name=password]')}).locator('button[type=submit],button:not([type])').first().click()]);
    await customerPage.goto(root+'/layanan?type=day_care');
    const dayCard=customerPage.locator('.service-catalog-card').filter({hasText:'V18 QA Day Care'});
    await dayCard.getByRole('link',{name:'Pilih layanan'}).click();
    await customerPage.locator('#pc-booking').waitFor({state:'visible'});
    assert.equal(await customerPage.locator('button[data-type=daycare]').getAttribute('aria-pressed'),'true');
    assert.equal(await customerPage.locator('input[name=service_id]:checked').getAttribute('data-name'),'V18 QA Day Care');
    await customerPage.locator('button[data-type=pet_hotel]').click();
    assert(!(await customerPage.locator('[data-category=daycare]').first().isVisible()));
    await customerContext.close();
    assert.deepEqual(errors,[]);
    await ctx.close();
  } finally { await browser.close(); }
  console.log('V18 service workflow, master facility, calendar, responsive geometry and catalog passed.');
})().catch(error=>{console.error(error);process.exitCode=1});
