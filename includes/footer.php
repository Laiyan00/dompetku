<?php
// includes/footer.php — dialog konfirmasi hapus, toast, dan script
$flash = get_flash();
$flash_type = is_array($flash) && ($flash['type'] ?? '') === 'success' ? 'success' : 'error';
$flash_message = is_array($flash) ? (string) ($flash['message'] ?? '') : '';
?>
    </main>

    <!-- Konfirmasi hapus transaksi -->
    <div class="overlay" id="modal-hapus" aria-hidden="true">
        <div class="overlay-backdrop" data-close-modal></div>
        <section class="bottom-sheet bottom-sheet-sm" role="dialog" aria-modal="true" aria-labelledby="modal-hapus-title" tabindex="-1">
            <div class="sheet-handle" aria-hidden="true"></div>
            <div class="confirm-body">
                <span class="confirm-icon" aria-hidden="true">
                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <path d="M4 7h16"/>
                        <path d="M9 7V4h6v3"/>
                        <path d="M6.5 7l1 13h9l1-13"/>
                        <path d="M10 11v5M14 11v5"/>
                    </svg>
                </span>
                <h2 class="sheet-title" id="modal-hapus-title">Hapus transaksi?</h2>
                <p class="confirm-text">
                    Transaksi <strong id="hapus-info">ini</strong> akan dihapus permanen dan tidak bisa dikembalikan.
                </p>
            </div>
            <div class="confirm-actions">
                <button type="button" class="btn btn-ghost tap-scale" data-close-modal>Batal</button>
                <button type="button" class="btn btn-danger tap-scale" id="btn-konfirmasi-hapus">Ya, Hapus</button>
            </div>
        </section>
    </div>

    <!-- Region toast -->
    <div class="toast-region" id="toast-region" aria-live="polite" aria-atomic="true">
        <?php if ($flash_message !== ''): ?>
            <div class="toast toast-<?= e($flash_type) ?>" data-toast role="status">
                <span class="toast-icon" aria-hidden="true">
                    <?php if ($flash_type === 'success'): ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M5 12.5l4.5 4.5L19 7.5"/>
                        </svg>
                    <?php else: ?>
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M12 7v6"/>
                            <path d="M12 17h.01"/>
                            <circle cx="12" cy="12" r="9"/>
                        </svg>
                    <?php endif; ?>
                </span>
                <span class="toast-message"><?= e($flash_message) ?></span>
            </div>
        <?php endif; ?>
    </div>

    <script src="assets/js/app.js" defer></script>
</div>
</body>
</html>
