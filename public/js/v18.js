(() => {
  'use strict';
  const type = document.getElementById('jenis');
  if (!type || !document.getElementById('v17-digital-benefits')) return;
  const byId = id => document.getElementById(id);
  const form = type.closest('form');
  const rows = [...form.querySelectorAll('[data-facility-row]')];
  const image = byId('v18-preview-image');
  const render = () => {
    const grooming = type.value === 'grooming';
    const digital = byId('v17-digital-benefits');
    digital.hidden = false;
    digital.disabled = false;
    byId('service_mode').disabled = grooming;
    byId('capacity-field').hidden = grooming;
    byId('kapasitas').required = !grooming;
    byId('kapasitas').disabled = grooming;
    form.querySelectorAll('.grooming-field').forEach(field => {
      field.hidden = !grooming;
      field.querySelectorAll('input').forEach(input => {
        input.disabled = !grooming;
        input.required = grooming && input.id === 'durasi';
      });
    });
    const selected = rows.filter(row => {
      const checkbox = row.querySelector('input[type=checkbox]');
      const incompatible = !!row.dataset.feature && (grooming !== row.dataset.feature.startsWith('grooming_'));
      checkbox.disabled = incompatible;
      const checked = checkbox.checked && !incompatible;
      row.querySelector('input[type=number]').disabled = !checked;
      return checked;
    });
    form.querySelector('[data-facility-count]').textContent = `${selected.length} dipilih`;
    const search = byId('facility-search')?.value.trim().toLocaleLowerCase('id') || '';
    rows.forEach(row => { row.hidden = row.querySelector('input[type=checkbox]').disabled || !row.textContent.toLocaleLowerCase('id').includes(search); });
    const noResults = form.querySelector('[data-facility-no-results]');
    if (noResults) noResults.hidden = rows.some(row => !row.hidden);
    const name = byId('nama').value.trim();
    const dayCare = !grooming && byId('service_mode').value === 'day_care';
    byId('v18-preview-name').textContent = name || 'Nama paket';
    byId('v18-preview-type').textContent = grooming ? 'Grooming' : dayCare ? 'Day Care' : type.value ? 'Pet Hotel' : 'Jenis belum dipilih';
    byId('v18-preview-description').textContent = byId('deskripsi').value.trim() || 'Deskripsi paket';
    const rawPrice = byId('tarif').value.trim().replace(/^Rp\s*/i, '');
    let price = NaN;
    if (/^\d+(?:[.,]0{1,2})?$/.test(rawPrice)) price = Number(rawPrice.replace(/[.,]0{1,2}$/, ''));
    else if (/^\d{1,3}(?:\.\d{3})+(?:,0{1,2})?$/.test(rawPrice)) price = Number(rawPrice.replace(/,0{1,2}$/, '').replace(/\./g, ''));
    byId('v18-preview-price').textContent = Number.isFinite(price) ? `Rp ${new Intl.NumberFormat('id-ID').format(price)}` : 'Tarif belum valid';
    byId('v18-preview-unit').textContent = grooming ? ' per layanan' : dayCare ? ' per sesi' : type.value ? ' per malam' : '';
    const capabilities = selected.filter(row => row.dataset.feature).length;
    byId('v18-preview-benefits').textContent = `${selected.length} manfaat · ${capabilities} fitur terintegrasi`;
    const selectedArt = form.querySelector('input[name=gambar]:checked');
    if (selectedArt) image.src = selectedArt.closest('label').querySelector('img').src;
  };
  form.addEventListener('input', render);
  form.addEventListener('change', render);
  render();
})();
