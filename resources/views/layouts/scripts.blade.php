<script>
(function () {
    var digits = function (v) { return (v || '').replace(/\D/g, ''); };
    var group = function (v) { return digits(v).replace(/\B(?=(\d{3})+(?!\d))/g, '.'); };
    var rupiah = function (v) { return 'Rp' + (group(v) || '0'); };

    function lockButtons(form) {
        form.querySelectorAll('button[type="submit"][data-kas-busy]').forEach(function (b) {
            b.textContent = b.dataset.kasBusy;
            b.disabled = true;
        });
    }

    document.addEventListener('DOMContentLoaded', function () {
        // Input uang: pemisah ribuan saat mengetik.
        document.querySelectorAll('.kas-money').forEach(function (el) {
            el.value = group(el.value);
            el.addEventListener('input', function () { el.value = group(el.value); });
        });

        // Toast: hilang sendiri, bisa ditutup.
        document.querySelectorAll('[data-kas-autohide]').forEach(function (el) {
            setTimeout(function () { el.remove(); }, parseInt(el.dataset.kasAutohide, 10) || 6000);
        });
        document.addEventListener('click', function (e) {
            var b = e.target.closest('[data-kas-dismiss]');
            if (b) { b.closest('.kas-toast').remove(); }
        });

        // Form transaksi: kategori mengikuti jenis; ganti jenis mengosongkan pilihan.
        document.querySelectorAll('[data-kas-txform]').forEach(function (form) {
            var select = form.querySelector('select[name="category_id"]');
            var hint = form.querySelector('[data-kas-sales-hint]');
            var all = Array.prototype.map.call(select.querySelectorAll('option[data-type]'), function (o) {
                return { value: o.value, text: o.textContent, type: o.dataset.type, code: o.dataset.code };
            });
            var selected = select.dataset.selected || '';

            function toggleHint() {
                if (!hint) { return; }
                var o = select.options[select.selectedIndex];
                hint.hidden = !(o && o.dataset.code === 'sales');
            }
            function render(keep) {
                var type = (form.querySelector('input[name="type"]:checked') || {}).value;
                var current = keep ? selected : '';
                select.innerHTML = '';
                var blank = document.createElement('option');
                blank.value = ''; blank.textContent = select.dataset.placeholder || '';
                select.appendChild(blank);
                all.filter(function (c) { return c.type === type; }).forEach(function (c) {
                    var o = document.createElement('option');
                    o.value = c.value; o.textContent = c.text; o.dataset.code = c.code;
                    if (c.value === current) { o.selected = true; }
                    select.appendChild(o);
                });
                toggleHint();
            }
            form.querySelectorAll('input[name="type"]').forEach(function (r) {
                r.addEventListener('change', function () { selected = ''; render(false); });
            });
            select.addEventListener('change', function () { selected = select.value; toggleHint(); });
            render(true);
        });

        // Submit: uang jadi digit, tombol jadi "Menyimpan…" dan nonaktif.
        // Form dengan data-kas-confirm-modal: bila saldo berubah, tampilkan modal konfirmasi dulu.
        document.querySelectorAll('form').forEach(function (form) {
            form.addEventListener('submit', function (e) {
                var modalId = form.dataset.kasConfirmModal;
                var watched = form.querySelector('[data-kas-initial]');
                if (modalId && watched && form.dataset.kasConfirmed !== '1' && digits(watched.value) !== watched.dataset.kasInitial) {
                    e.preventDefault();
                    var from = document.querySelector('[data-kas-confirm-from]');
                    var to = document.querySelector('[data-kas-confirm-to]');
                    if (from) { from.textContent = rupiah(watched.dataset.kasInitial); }
                    if (to) { to.textContent = rupiah(watched.value); }
                    document.getElementById(modalId + '-trigger').click();
                    return;
                }
                form.querySelectorAll('.kas-money').forEach(function (el) { el.value = digits(el.value); });
                lockButtons(form);
            });
        });
        document.querySelectorAll('[data-kas-confirm-submit]').forEach(function (b) {
            b.addEventListener('click', function () {
                var form = document.getElementById(b.dataset.kasConfirmSubmit);
                form.dataset.kasConfirmed = '1';
                b.disabled = true;
                form.requestSubmit();
            });
        });

        // Tukar panel di dalam popup (Detail <-> Konfirmasi hapus).
        document.addEventListener('click', function (e) {
            var btn = e.target.closest('[data-kas-toggle]');
            if (!btn) { return; }
            btn.dataset.kasToggle.split(',').forEach(function (sel) {
                var el = document.querySelector(sel.trim());
                if (el) { el.hidden = !el.hidden; }
            });
        });

        // Popup yang ditampilkan server: klik di luar kotak atau tombol Esc = tutup (kembali ke daftar).
        var staticModal = document.querySelector('[data-kas-static-modal]');
        if (staticModal) {
            staticModal.addEventListener('click', function (e) {
                if (e.target === staticModal) { window.location.href = staticModal.dataset.kasCloseUrl; }
            });
            document.addEventListener('keydown', function (e) {
                if (e.key === 'Escape') { window.location.href = staticModal.dataset.kasCloseUrl; }
            });
        }

        // Pindah antar-modal Bootstrap tanpa kembali ke daftar.
        var switching = false;
        document.addEventListener('click', function (e) {
            if (e.target.closest('[data-kas-switch]')) { switching = true; }
        });
        // Modal yang dibuka server (detail/ubah): buka otomatis; saat ditutup kembali ke daftar.
        document.querySelectorAll('.modal[data-kas-close-url]').forEach(function (m) {
            m.addEventListener('hidden.bs.modal', function () {
                if (switching) { switching = false; return; }
                window.location.href = m.dataset.kasCloseUrl;
            });
        });
        var auto = document.getElementById('kas-auto-modal');
        if (auto) { auto.click(); }
    });

    // Tombol tidak boleh tetap nonaktif bila halaman dipulihkan dari tombol Kembali.
    window.addEventListener('pageshow', function (e) { if (e.persisted) { window.location.reload(); } });
})();
</script>
