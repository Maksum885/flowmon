/* Tunas Flowmon: menu, theme, live refresh, interactive charts. No dependencies. */
(function () {
    'use strict';

    var body = document.body;

    var html = document.documentElement;
    var store = function (k, v) { try { localStorage.setItem(k, v); } catch (e) {} };
    var mobile = window.matchMedia('(max-width: 920px)');

    // ---------- sidebar: drawer on small screens, wide / icon-only on desktop ----------
    var toggle = document.querySelector('[data-nav-toggle]');
    function setNav(open) {
        body.classList.toggle('nav-open', open);
        if (toggle && mobile.matches) { toggle.setAttribute('aria-expanded', open ? 'true' : 'false'); }
    }
    function syncToggle() {
        if (!toggle) { return; }
        toggle.setAttribute('aria-expanded', mobile.matches ? (body.classList.contains('nav-open') ? 'true' : 'false') : (html.classList.contains('side-mini') ? 'false' : 'true'));
    }
    if (toggle) {
        toggle.addEventListener('click', function () {
            if (mobile.matches) { setNav(!body.classList.contains('nav-open')); return; }
            var mini = html.classList.toggle('side-mini');
            store('flowmon.side', mini ? 'mini' : 'wide');
            syncToggle();
        });
        mobile.addEventListener('change', function () { setNav(false); syncToggle(); });
        syncToggle();
    }

    // ---------- light / dark theme ----------
    document.querySelectorAll('[data-theme-toggle]').forEach(function (b) {
        b.addEventListener('click', function () {
            var t = html.getAttribute('data-theme') === 'dark' ? 'light' : 'dark';
            html.setAttribute('data-theme', t);
            store('flowmon.theme', t);
        });
    });
    document.querySelectorAll('[data-nav-close]').forEach(function (el) { el.addEventListener('click', function () { setNav(false); }); });

    // ---------- account menu ----------
    var menu = document.querySelector('.usermenu');
    document.addEventListener('click', function (e) { if (menu && menu.open && !menu.contains(e.target)) { menu.open = false; } });
    document.addEventListener('keydown', function (e) {
        if (e.key !== 'Escape') { return; }
        if (menu) { menu.open = false; }
        setNav(false);
    });

    // ---------- top bar shadow on scroll ----------
    var top = document.querySelector('.top');
    if (top) {
        var onScroll = function () { top.classList.toggle('scrolled', window.scrollY > 4); };
        window.addEventListener('scroll', onScroll, { passive: true });
        onScroll();
    }

    // ---------- toast ----------
    var toast = document.querySelector('[data-toast]');
    if (toast) {
        var hide = function () { toast.classList.add('hide'); };
        toast.querySelector('[data-toast-close]').addEventListener('click', hide);
        setTimeout(hide, 6000);
    }

    // ---------- interactive line charts ----------
    // Each <svg data-chart> carries its points as JSON: {pts:[[x, y, "time", "value"], ...]}.
    // A crosshair snaps to the nearest point; arrow keys move it when the chart has focus.
    function initCharts(root) {
        (root || document).querySelectorAll('svg[data-chart]').forEach(function (svg) {
            if (svg.__chart) { return; }
            svg.__chart = true;
            var data;
            try { data = JSON.parse(svg.getAttribute('data-chart')); } catch (e) { return; }
            var pts = data.pts || [];
            if (!pts.length) { return; }
            var wrap = svg.parentNode;
            var ns = 'http://www.w3.org/2000/svg';
            var cross = document.createElementNS(ns, 'line');
            cross.setAttribute('class', 'chart-cross');
            cross.setAttribute('y1', data.y0);
            cross.setAttribute('y2', data.y1);
            cross.style.display = 'none';
            var dot = document.createElementNS(ns, 'circle');
            dot.setAttribute('class', 'chart-dot');
            dot.setAttribute('r', 5);
            dot.style.display = 'none';
            svg.appendChild(cross);
            svg.appendChild(dot);
            var tip = document.createElement('div');
            tip.className = 'chart-tip';
            tip.style.display = 'none';
            var val = document.createElement('b');
            var when = document.createElement('div');
            var key = document.createElement('span');
            key.className = 'key';
            when.appendChild(key);
            var whenText = document.createTextNode('');
            when.appendChild(whenText);
            tip.appendChild(val);
            tip.appendChild(when);
            wrap.appendChild(tip);
            var idx = -1;

            function show(i) {
                idx = Math.max(0, Math.min(pts.length - 1, i));
                var p = pts[idx];
                cross.setAttribute('x1', p[0]);
                cross.setAttribute('x2', p[0]);
                dot.setAttribute('cx', p[0]);
                dot.setAttribute('cy', p[1]);
                cross.style.display = dot.style.display = '';
                val.textContent = p[3];
                whenText.textContent = p[2];
                var box = svg.getBoundingClientRect();
                var vb = svg.viewBox.baseVal;
                var px = p[0] / vb.width * box.width;
                var py = p[1] / vb.height * box.height;
                tip.style.display = '';
                var half = tip.offsetWidth / 2;
                tip.style.left = Math.max(half, Math.min(box.width - half, px)) + 'px';
                tip.style.top = Math.max(tip.offsetHeight + 14, py) + 'px';
            }
            function hide() {
                cross.style.display = dot.style.display = tip.style.display = 'none';
            }
            function nearest(clientX) {
                var box = svg.getBoundingClientRect();
                var x = (clientX - box.left) / box.width * svg.viewBox.baseVal.width;
                var lo = 0, hi = pts.length - 1;
                while (hi - lo > 1) {
                    var mid = (lo + hi) >> 1;
                    if (pts[mid][0] < x) { lo = mid; } else { hi = mid; }
                }
                return Math.abs(pts[lo][0] - x) <= Math.abs(pts[hi][0] - x) ? lo : hi;
            }
            svg.addEventListener('pointermove', function (e) { show(nearest(e.clientX)); });
            svg.addEventListener('pointerleave', hide);
            svg.addEventListener('focus', function () { show(idx < 0 ? pts.length - 1 : idx); });
            svg.addEventListener('blur', hide);
            svg.addEventListener('keydown', function (e) {
                if (e.key === 'ArrowLeft') { show(idx - 1); e.preventDefault(); }
                if (e.key === 'ArrowRight') { show(idx + 1); e.preventDefault(); }
                if (e.key === 'Home') { show(0); e.preventDefault(); }
                if (e.key === 'End') { show(pts.length - 1); e.preventDefault(); }
            });
        });
    }
    initCharts();

    // ---------- live refresh ----------
    // Pages with [data-live-root] re-fetch themselves every N seconds and swap the
    // content in place (no full reload). Paused while the tab is hidden, while the
    // user is typing, or when turned off with the Live button (remembered).
    var root = document.querySelector('[data-live-root]');
    var btn = document.querySelector('[data-live-toggle]');
    if (root && btn) {
        var every = (parseInt(root.getAttribute('data-live-root'), 10) || 15) * 1000;
        var label = btn.querySelector('span');
        var paused = localStorage.getItem('flowmon.live') === 'off';
        var last = Date.now();
        var busy = false;

        var two = function (n) { return (n < 10 ? '0' : '') + n; };
        // always 24-hour, e.g. 23:20:29
        var fmt = function (d) { return two(d.getHours()) + ':' + two(d.getMinutes()) + ':' + two(d.getSeconds()); };
        var t = function (k) { return btn.getAttribute('data-t-' + k) || ''; };
        var render = function () {
            btn.classList.toggle('paused', paused);
            btn.setAttribute('aria-pressed', paused ? 'false' : 'true');
            label.textContent = paused ? t('off') : t('live') + ' · ' + fmt(new Date(last));
            btn.title = paused ? t('resume') : t('pause');
        };
        var refresh = function () {
            if (busy || paused || document.hidden) { return; }
            var a = document.activeElement;
            if (a && root.contains(a) && /INPUT|SELECT|TEXTAREA/.test(a.tagName)) { return; }
            busy = true;
            btn.classList.add('loading');
            root.classList.add('refreshing');
            fetch(location.href, { headers: { 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) {
                    if (r.redirected || !r.ok) { throw new Error('reload'); }
                    return r.text();
                })
                .then(function (html) {
                    var doc = new DOMParser().parseFromString(html, 'text/html');
                    var fresh = doc.querySelector('[data-live-root]');
                    if (!fresh) { throw new Error('reload'); }
                    root.innerHTML = fresh.innerHTML;
                    // Alert counters in the sidebar and the bell follow the fresh page
                    ['#sidebar .nav', '[data-bell]'].forEach(function (sel) {
                        var a = doc.querySelector(sel), b = document.querySelector(sel);
                        if (a && b) { b.innerHTML = a.innerHTML; }
                    });
                    initCharts(root);
                    last = Date.now();
                })
                .catch(function (e) { if (e.message === 'reload') { location.reload(); } })
                .then(function () {
                    busy = false;
                    btn.classList.remove('loading');
                    root.classList.remove('refreshing');
                    render();
                });
        };
        btn.addEventListener('click', function () {
            paused = !paused;
            store('flowmon.live', paused ? 'off' : 'on');
            render();
            if (!paused) { refresh(); }
        });
        document.addEventListener('visibilitychange', function () { if (!document.hidden && Date.now() - last > every) { refresh(); } });
        setInterval(refresh, every);
        render();
    }
})();
