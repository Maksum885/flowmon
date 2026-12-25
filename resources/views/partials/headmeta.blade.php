<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<link rel="icon" type="image/png" href="{{ asset('images/brand/tunas-mark.png') }}">
<script>
/* Tema & sidebar dipasang sebelum halaman tampil, supaya tidak berkedip */
(function () {
    var d = document.documentElement, t = null;
    try { t = localStorage.getItem('flowmon.theme'); } catch (e) {}
    if (t !== 'light' && t !== 'dark') { t = window.matchMedia && matchMedia('(prefers-color-scheme: dark)').matches ? 'dark' : 'light'; }
    d.setAttribute('data-theme', t);
    try { if (localStorage.getItem('flowmon.side') === 'mini') { d.classList.add('side-mini'); } } catch (e) {}
})();
</script>
<link rel="preconnect" href="https://fonts.googleapis.com">
<link href="https://fonts.googleapis.com/css2?family=JetBrains+Mono:wght@500;600;700&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
<link rel="stylesheet" href="{{ asset('css/flowmon.css') }}?v={{ filemtime(public_path('css/flowmon.css')) }}">
