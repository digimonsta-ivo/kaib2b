<?php

declare(strict_types=1);

/**
 * Modal konfirmasi buatan sendiri (pengganti confirm()).
 * Dipakai tombol/form yang punya atribut data-confirm="Pesan..." (lihat js/modules/confirm.js).
 */
?>
<dialog class="modal" id="confirm-modal" aria-labelledby="confirm-title" aria-describedby="confirm-message">
    <div class="modal__body">
        <div class="modal__icon" data-confirm-icon><?= icon('alert', 22) ?></div>
        <h2 id="confirm-title">Yakin melanjutkan?</h2>
        <p id="confirm-message"></p>
        <div class="field mt-4" data-confirm-reason hidden>
            <label class="label" for="confirm-reason-input">Alasan <span class="req">*</span></label>
            <textarea class="textarea" id="confirm-reason-input" rows="3" maxlength="255" placeholder="Tuliskan alasan singkat"></textarea>
            <p class="field-error" data-confirm-reason-error hidden>Alasan wajib diisi.</p>
        </div>
    </div>
    <div class="modal__actions">
        <button type="button" class="btn btn--ghost" data-confirm-cancel>Batal</button>
        <button type="button" class="btn btn--danger" data-confirm-ok>Ya, lanjutkan</button>
    </div>
</dialog>
