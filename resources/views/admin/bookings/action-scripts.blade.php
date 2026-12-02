<script>
(() => {
    const dialogs = [...document.querySelectorAll('[data-pc-dialog]')];
    const selectAll = document.getElementById('select-all-bookings');
    const boxes = [...document.querySelectorAll('.booking-select:not(:disabled)')];
    const bulk = document.getElementById('pc-bulk-open');
    const count = document.getElementById('selected-booking-count');
    const update = () => {
        const n = boxes.filter(b => b.checked).length;
        if (count) count.textContent = n;
        if (bulk) bulk.disabled = n === 0;
        if (selectAll) {
            selectAll.disabled = boxes.length === 0;
            selectAll.checked = boxes.length > 0 && n === boxes.length;
            selectAll.indeterminate = n > 0 && n < boxes.length;
        }
        return n;
    };
    selectAll?.addEventListener('change', () => { boxes.forEach(b => b.checked = selectAll.checked); update(); });
    boxes.forEach(b => b.addEventListener('change', update));
    window.addEventListener('pageshow', update);
    update();
    dialogs.forEach(dialog => {
        let trigger = null;
        const form = dialog.querySelector('form');
        const reason = form.querySelector('[name="delete_reason"]');
        const confirm = form.querySelector('[name="archive_confirm"]');
        const submit = form.querySelector('[data-pc-submit]');
        const sync = () => { if (reason && confirm) submit.disabled = !reason.value.trim() || !confirm.checked; };
        form.addEventListener('input', sync);
        form.addEventListener('change', sync);
        document.querySelectorAll('[data-pc-open]').forEach(button => {
            if (button.dataset.pcOpen !== dialog.id) return;
            button.addEventListener('click', () => {
                trigger = button;
                if (button === bulk) {
                    const n = update();
                    if (!n) return;
                    dialog.querySelector('[data-pc-title]').textContent = `Arsipkan ${n} booking?`;
                }
                if (confirm) confirm.checked = false;
                sync();
                dialog.showModal();
                (reason || dialog.querySelector('[data-pc-close]'))?.focus();
            });
        });
        dialog.querySelectorAll('[data-pc-close]').forEach(button => button.addEventListener('click', () => dialog.close()));
        dialog.addEventListener('close', () => trigger?.focus());
        form.addEventListener('submit', event => {
            if ((reason && !reason.value.trim()) || (confirm && !confirm.checked) || (trigger === bulk && !update())) {
                event.preventDefault(); return;
            }
            submit.disabled = true;
            submit.textContent = 'Memproses…';
        });
        sync();
    });
})();
</script>
