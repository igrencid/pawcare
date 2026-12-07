<div class="dm" id="dm" hidden>
    <div class="dm-backdrop" data-close></div>

    <div class="dm-box" role="dialog" aria-modal="true"
         aria-labelledby="dm-title" aria-describedby="dm-text">
        <div class="dm-icon" id="dm-icon" aria-hidden="true">!</div>
        <h3 id="dm-title"></h3>
        <p id="dm-text"></p>

        <div class="dm-actions">
            <button type="button" class="dm-btn" id="dm-cancel" data-close>Batal</button>

            <form method="POST" id="dm-form-delete" hidden>
                @csrf
                @method('DELETE')
                <button type="submit" class="dm-btn is-danger">Ya, hapus</button>
            </form>

            <form method="POST" id="dm-form-deactivate" hidden>
                @csrf
                @method('PATCH')
                <button type="submit" class="dm-btn is-primary">Nonaktifkan</button>
            </form>
        </div>
    </div>
</div>

<style>
    .dm[hidden],.dm [hidden]{display:none!important}
    .dm{position:fixed;inset:0;z-index:1000;display:grid;place-items:center;padding:20px}
    .dm-backdrop{position:absolute;inset:0;background:rgba(31,58,48,.48);backdrop-filter:blur(2px)}
    .dm-box{position:relative;width:100%;max-width:440px;padding:30px;background:#fff;border-radius:24px;text-align:center;box-shadow:0 24px 60px rgba(31,58,48,.25)}
    .dm-icon{width:56px;height:56px;margin:0 auto 16px;border-radius:18px;display:grid;place-items:center;background:#f9e3de;color:#b3402a;font-size:28px;font-weight:800}
    .dm-icon.is-info{background:#fdf0d5;color:#9a6b1f}
    .dm-box h3{margin:0 0 10px;color:#1f3a30;font-size:22px}
    .dm-box p{margin:0;color:#6b7a72;line-height:1.6}
    .dm-box p b{color:#1f3a30}
    .dm-actions{display:flex;justify-content:center;align-items:center;gap:10px;flex-wrap:wrap;margin-top:24px}
    .dm-actions form{margin:0}
    .dm-btn{padding:11px 18px;border:1px solid #e8ece9;border-radius:11px;background:#fff;color:#2b7355;font:inherit;font-weight:700;cursor:pointer}
    .dm-btn.is-danger{background:#b3402a;border-color:#b3402a;color:#fff}
    .dm-btn.is-primary{background:#2b7355;border-color:#2b7355;color:#fff}
</style>

<script>
(() => {
    const modal = document.getElementById('dm');
    const title = document.getElementById('dm-title');
    const text = document.getElementById('dm-text');
    const icon = document.getElementById('dm-icon');
    const deleteForm = document.getElementById('dm-form-delete');
    const deactivateForm = document.getElementById('dm-form-deactivate');
    const cancel = document.getElementById('dm-cancel');
    let previousFocus = null;

    function addBoldName(name) {
        const bold = document.createElement('b');
        bold.textContent = name;
        text.appendChild(bold);
    }

    function openModal(button) {
        const facility = button.hasAttribute('data-facility');
        const noun = facility ? 'Fasilitas' : 'Layanan';
        const name = button.dataset.name || noun.toLowerCase() + ' ini';
        const bookings = Number.parseInt(button.dataset.bookings, 10) || 0;
        const schedules = Number.parseInt(button.dataset.jadwal, 10) || 0;
        const active = button.dataset.active === '1';
        const packages = Number.parseInt(button.dataset.packages, 10) || 0;
        const used = facility ? packages > 0 : bookings + schedules > 0;

        text.replaceChildren();
        deleteForm.hidden = true;
        deactivateForm.hidden = true;
        icon.classList.toggle('is-info', used);

        if (!used) {
            title.textContent = `Hapus ${noun.toLowerCase()}?`;
            text.append(noun + ' ');
            addBoldName(name);
            text.append(' akan dihapus permanen dan tidak bisa dikembalikan.');
            deleteForm.action = button.dataset.deleteUrl;
            deleteForm.hidden = false;
        } else {
            title.textContent = `${noun} tidak bisa dihapus`;
            text.append(noun + ' ');
            addBoldName(name);
            text.append(facility ? ` masih dipakai ${packages} paket. ` : ` sudah dipakai ${bookings} booking dan ${schedules} jadwal. `);

            if (active) {
                text.append(facility ? 'Nonaktifkan fasilitas agar tidak ditawarkan pada reservasi baru. Riwayatnya tetap tersimpan.' : 'Nonaktifkan layanan agar tidak muncul di katalog. Riwayatnya tetap tersimpan.');
                deactivateForm.action = button.dataset.deactivateUrl;
                deactivateForm.hidden = false;
            } else {
                text.append(`${noun} ini sudah nonaktif. Riwayatnya tetap tersimpan.`);
            }
        }

        previousFocus = document.activeElement;
        modal.hidden = false;
        document.body.style.overflow = 'hidden';
        cancel.focus();
    }

    function closeModal() {
        modal.hidden = true;
        document.body.style.overflow = '';
        previousFocus?.focus();
    }

    document.addEventListener('click', (event) => {
        const button = event.target.closest('[data-delete]');
        if (button) {
            event.preventDefault();
            openModal(button);
            return;
        }

        if (event.target.closest('[data-close]')) {
            closeModal();
        }
    });

    document.addEventListener('keydown', (event) => {
        if (event.key === 'Escape' && !modal.hidden) {
            closeModal();
        }
    });
})();
</script>
