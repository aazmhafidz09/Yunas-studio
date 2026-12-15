// Auto-format input bernama `data-rupiah` dengan titik ribuan (50000 -> 50.000).
(function () {
    function digits(v) { return String(v || '').replace(/\D/g, ''); }
    function format(el) {
        var d = digits(el.value).replace(/^0+(?=\d)/, '');
        el.value = d ? d.replace(/\B(?=(\d{3})+(?!\d))/g, '.') : '';
    }
    window.rupiahValue = function (el) { return parseInt(digits(el.value), 10) || 0; };

    document.addEventListener('input', function (e) {
        if (e.target.matches && e.target.matches('input[data-rupiah]')) format(e.target);
    });
    // Sebelum submit, kirim angka murni (tanpa titik) ke server.
    document.addEventListener('submit', function (e) {
        e.target.querySelectorAll('input[data-rupiah]').forEach(function (el) { el.value = digits(el.value); });
    }, true);
    // Format nilai awal (mis. old()/data dari server).
    document.addEventListener('DOMContentLoaded', function () {
        document.querySelectorAll('input[data-rupiah]').forEach(format);
    });
})();
