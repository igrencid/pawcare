<dialog class="pc-booking-dialog" id="{{ $dialogId }}" aria-labelledby="{{ $dialogId }}-title" data-pc-dialog>
    <form id="{{ $formId }}" method="POST" action="{{ $action }}" data-pc-archive-form>
        @csrf
        @method('DELETE')
        <div class="pc-dialog-top"><span class="pc-dialog-symbol"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true"><path d="M3 6h18M9 6V4h6v2M5 6l1 14h12l1-14M10 10v6m4-6v6"/></svg></span><button type="button" class="pc-dialog-close" data-pc-close aria-label="Tutup dialog">×</button></div>
        <h2 id="{{ $dialogId }}-title" data-pc-title>{{ $heading }}</h2>
        <p>Booking akan dipindahkan ke arsip dan kapasitas reservasi dilepas. Data transaksi tetap tersimpan. Tidak ada refund otomatis.</p>
        <label class="pc-field" for="{{ $dialogId }}-reason">Alasan penghapusan</label>
        <textarea id="{{ $dialogId }}-reason" name="delete_reason" maxlength="255" rows="3" placeholder="Contoh: booking percobaan atau duplikat" required>{{ old('delete_reason') }}</textarea>
        @error('delete_reason')<p class="pc-error" role="alert">{{ $message }}</p>@enderror
        <label class="pc-confirm"><input type="checkbox" name="archive_confirm" value="1" required><span>Saya memastikan tidak ada hewan yang masih dititipkan atau dirawat, dan pembayaran sudah ditangani.</span></label>
        @error('archive_confirm')<p class="pc-error" role="alert">{{ $message }}</p>@enderror
        <div class="pc-dialog-footer">
            <button type="button" class="pc-action" data-pc-close>Batal</button>
            <button type="submit" class="pc-action pc-action--solid" data-pc-submit disabled>Arsipkan booking</button>
        </div>
    </form>
</dialog>
