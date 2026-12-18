/* assets/js/dashboard-ui.js
 * ---------------------------------------------------------------------------
 * Capa de interfaz del dashboard (sin dependencias propias; usa Bootstrap 5 y,
 * si está presente, Chart.js 4).
 *
 *  1. Sidebar: modo expandido / compacto (rail), móvil off-canvas y tooltips.
 *  2. Indicador activo tipo píldora que se desliza entre elementos del menú.
 *  3. Transición entre vistas: fade-out + skeleton mientras carga la página.
 *  4. Pantalla de entrada (logo + cortina) una vez por sesión del navegador.
 *  5. Aparición escalonada de encabezado, KPIs y paneles.
 *  6. Contadores de KPI y gráficas declarativas (barras y medidor semicircular).
 *
 * Todo respeta prefers-reduced-motion.
 * ------------------------------------------------------------------------- */
(function () {
    'use strict';

    var html = document.documentElement;
    var mqReduce = window.matchMedia('(prefers-reduced-motion: reduce)');
    var mqMobile = window.matchMedia('(max-width: 991.98px)');

    var sidebar = document.getElementById('sidebar');
    var content = document.getElementById('content');
    var overlay = document.getElementById('overlay');
    var toggleBtn = document.getElementById('sidebarToggle');

    function reduced() { return mqReduce.matches; }

    // Lee una duración CSS (ms o s) desde :root
    function cssMs(name, fallback) {
        var v = getComputedStyle(html).getPropertyValue(name).trim();
        if (!v) return fallback;
        return v.endsWith('ms') ? parseFloat(v) : parseFloat(v) * 1000;
    }
    function cssVar(name, fallback) {
        var v = getComputedStyle(html).getPropertyValue(name).trim();
        return v || fallback;
    }

    /* =====================================================================
     * 1. SIDEBAR
     * =================================================================== */
    var tooltips = [];

    function isRail() { return html.classList.contains('sidebar-rail') && !mqMobile.matches; }

    function syncTooltips() {
        var enable = isRail();
        tooltips.forEach(function (t) { enable ? t.enable() : (t.hide(), t.disable()); });
    }

    function syncAria() {
        if (!toggleBtn) return;
        var expanded = mqMobile.matches ? html.classList.contains('sidebar-open') : !isRail();
        toggleBtn.setAttribute('aria-expanded', expanded ? 'true' : 'false');
    }

    // Tooltips (necesitan Bootstrap, que se carga con defer): se crean en DOMContentLoaded
    function initTooltips() {
        if (!window.bootstrap || !bootstrap.Tooltip) return;
        if (sidebar) {
            sidebar.querySelectorAll('[data-sb-tooltip]').forEach(function (el) {
                tooltips.push(bootstrap.Tooltip.getOrCreateInstance(el, {
                    title: el.getAttribute('data-sb-tooltip'),
                    placement: 'right',
                    trigger: 'hover focus',
                    customClass: 'sb-tooltip',
                    container: 'body'
                }));
            });
        }
        document.querySelectorAll('.topbar [data-bs-toggle="tooltip"]').forEach(function (el) {
            bootstrap.Tooltip.getOrCreateInstance(el);
        });
        syncTooltips();
    }

    function closeMobile() {
        html.classList.remove('sidebar-open');
        if (overlay) overlay.classList.remove('active');
        document.body.style.overflow = '';
        syncAria();
    }

    function initSidebar() {
        if (!sidebar) return;

        if (toggleBtn) {
            toggleBtn.addEventListener('click', function (e) {
                e.stopPropagation();
                if (mqMobile.matches) {
                    var open = html.classList.toggle('sidebar-open');
                    if (overlay) overlay.classList.toggle('active', open);
                    document.body.style.overflow = open ? 'hidden' : '';
                } else {
                    var rail = html.classList.toggle('sidebar-rail');
                    try { localStorage.setItem('edu_sidebar', rail ? 'rail' : 'expanded'); } catch (err) { /* sin storage */ }
                    syncTooltips();
                }
                syncAria();
            });
        }

        if (overlay) overlay.addEventListener('click', closeMobile);
        document.addEventListener('keydown', function (e) {
            if (e.key === 'Escape' && html.classList.contains('sidebar-open')) closeMobile();
        });

        var onBreakpoint = function () { closeMobile(); syncTooltips(); syncAria(); };
        mqMobile.addEventListener ? mqMobile.addEventListener('change', onBreakpoint) : mqMobile.addListener(onBreakpoint);

        syncTooltips();
        syncAria();
    }

    /* =====================================================================
     * 2. INDICADOR ACTIVO (píldora deslizante)
     * =================================================================== */
    var indicator, scrollBox;

    function moveIndicator(link, instant) {
        if (!indicator || !scrollBox) return;
        if (!link) { indicator.style.opacity = '0'; return; }
        var box = scrollBox.getBoundingClientRect();
        var r = link.getBoundingClientRect();
        if (instant) indicator.classList.add('no-anim');
        indicator.style.width = r.width + 'px';
        indicator.style.height = r.height + 'px';
        indicator.style.transform = 'translate(' + (r.left - box.left + scrollBox.scrollLeft) + 'px,' +
            (r.top - box.top + scrollBox.scrollTop) + 'px)';
        indicator.style.opacity = '1';
        if (instant) {
            void indicator.offsetWidth; // fuerza el reflow antes de reactivar la transición
            indicator.classList.remove('no-anim');
        }
    }

    function activeLink() { return sidebar ? sidebar.querySelector('.sb-link.active') : null; }

    function initIndicator() {
        if (!sidebar) return;
        indicator = sidebar.querySelector('.sb-indicator');
        scrollBox = sidebar.querySelector('.sb-scroll');
        if (!indicator) return;
        html.classList.add('has-sb-indicator');
        moveIndicator(activeLink(), true);

        // Sigue al elemento activo mientras el sidebar cambia de ancho
        if ('ResizeObserver' in window) {
            new ResizeObserver(function () { moveIndicator(activeLink(), true); }).observe(sidebar);
        }
        window.addEventListener('resize', function () { moveIndicator(activeLink(), true); });
    }

    /* =====================================================================
     * 3. TRANSICIÓN ENTRE VISTAS + SKELETON
     * =================================================================== */
    function shouldIntercept(a, e) {
        if (!a || e.defaultPrevented || e.button !== 0) return false;
        if (e.metaKey || e.ctrlKey || e.shiftKey || e.altKey) return false;
        if (a.hasAttribute('data-no-transition') || a.hasAttribute('download')) return false;
        if (a.target && a.target !== '_self') return false;
        if (a.getAttribute('data-bs-toggle')) return false;
        var href = a.getAttribute('href');
        if (!href || href.charAt(0) === '#' || href.indexOf('javascript:') === 0) return false;
        var url = new URL(a.href, location.href);
        if (url.origin !== location.origin) return false;
        if (url.pathname === location.pathname && url.search === location.search) return false;
        return url;
    }

    function showSkeleton() {
        html.classList.add('is-loading-view');
    }

    /* Precarga al pasar el cursor (o tocar) un enlace del menú: cuando haces clic,
       la página ya viene en camino. Chrome/Edge usan Speculation Rules; el resto, <link rel="prefetch">. */
    var prefetched = {};
    function initPrefetch() {
        var conn = navigator.connection;
        if (conn && (conn.saveData || /2g/.test(conn.effectiveType || ''))) return;

        if (HTMLScriptElement.supports && HTMLScriptElement.supports('speculationrules')) {
            var rules = document.createElement('script');
            rules.type = 'speculationrules';
            rules.textContent = JSON.stringify({
                prefetch: [{
                    source: 'document',
                    where: { and: [
                        { selector_matches: '#sidebar a.sb-link, a[data-transition]' },
                        { not: { selector_matches: '[data-no-transition], .active' } }
                    ] },
                    eagerness: 'moderate'
                }]
            });
            document.head.appendChild(rules);
            return;
        }

        var handler = function (e) {
            var a = e.target.closest && e.target.closest('#sidebar a.sb-link, a[data-transition]');
            if (!a || a.hasAttribute('data-no-transition') || prefetched[a.href]) return;
            var url = new URL(a.href, location.href);
            if (url.origin !== location.origin || url.pathname === location.pathname) return;
            prefetched[a.href] = true;
            var link = document.createElement('link');
            link.rel = 'prefetch';
            link.href = a.href;
            document.head.appendChild(link);
        };
        document.addEventListener('pointerover', handler, { passive: true });
        document.addEventListener('touchstart', handler, { passive: true });
    }

    function initTransitions() {
        document.addEventListener('click', function (e) {
            var a = e.target.closest && e.target.closest('#sidebar a.sb-link, a[data-transition]');
            var url = shouldIntercept(a, e);
            if (!url) return;
            e.preventDefault();

            // a) El indicador se desliza al nuevo elemento
            if (a.classList.contains('sb-link')) {
                var prev = activeLink();
                if (prev) { prev.classList.remove('active'); prev.removeAttribute('aria-current'); }
                a.classList.add('active');
                a.setAttribute('aria-current', 'page');
                moveIndicator(a, false);
            }
            tooltips.forEach(function (t) { t.hide(); });
            if (mqMobile.matches) closeMobile();

            if (reduced()) { location.assign(url.href); return; }


            // b) Fade-out de la vista actual y c) skeleton mientras llega la nueva.
            //    La navegación empieza en el mismo instante: la animación no añade espera.
            html.classList.add('is-leaving');
            showSkeleton();
            try { sessionStorage.setItem('edu_nav', '1'); } catch (err) { /* sin storage */ }
            location.assign(url.href);
        });

        initPrefetch();

        // Al volver con "Atrás" (bfcache), restaurar el estado
        window.addEventListener('pageshow', function (e) {
            if (!e.persisted) return;
            clearArrivalSkeleton();
            if (sidebar) {
                var here = location.pathname.split('/').pop();
                sidebar.querySelectorAll('.sb-link').forEach(function (l) {
                    var match = new URL(l.href).pathname.split('/').pop() === here;
                    l.classList.toggle('active', match);
                    match ? l.setAttribute('aria-current', 'page') : l.removeAttribute('aria-current');
                });
                moveIndicator(activeLink(), true);
            }
        });
    }

    /* =====================================================================
     * 4. PANTALLA DE ENTRADA (Intro Reveal)
     * =================================================================== */
    function initIntro() {
        var curtain = document.getElementById('introCurtain');
        if (!curtain) return 0;
        if (!html.classList.contains('show-intro') || reduced()) {
            curtain.remove();
            html.classList.remove('show-intro');
            return 0;
        }
        try { sessionStorage.setItem('edu_intro_visto', '1'); } catch (e) { /* sin storage */ }

        var hold = cssMs('--intro-hold', 650);
        var exit = cssMs('--intro-exit', 650);
        var done = false;
        function finish() {
            if (done) return;
            done = true;
            curtain.remove();
            html.classList.remove('show-intro');
        }
        setTimeout(function () {
            curtain.classList.add('is-leaving');
            curtain.addEventListener('transitionend', finish, { once: true });
            setTimeout(finish, exit + 200); // respaldo
        }, hold);

        // El contenido empieza a aparecer cuando la cortina va a la mitad
        return hold + exit * 0.45;
    }

    /* =====================================================================
     * 5. APARICIÓN ESCALONADA (Staggered Reveal)
     * =================================================================== */
    var SKIP = '.modal, script, style, template, link, .fab-container, .topbar, input[type="hidden"]';

    function collectRevealItems(root) {
        var items = [];
        Array.prototype.forEach.call(root.children, function (child) {
            if (child.matches(SKIP)) return;
            if (child.hasAttribute('data-reveal-group') || child.classList.contains('row')) {
                // En filas del grid, cada columna entra por separado
                Array.prototype.forEach.call(child.children, function (col) {
                    if (!col.matches(SKIP)) items.push(col);
                });
            } else {
                items.push(child);
            }
        });
        return items;
    }

    function staggerReveal(baseDelay) {
        if (!content) return;
        var step = cssMs('--reveal-step', 45);
        var maxSteps = 8;
        var i = 0;

        Array.prototype.forEach.call(content.children, function (root) {
            if (root.matches(SKIP)) return;
            root.classList.add('page-reveal');
            var items = collectRevealItems(root);
            if (!items.length) items = [root];
            items.forEach(function (el) {
                if (reduced()) return;
                el.style.setProperty('--reveal-delay', (baseDelay + Math.min(i, maxSteps) * step) + 'ms');
                el.classList.add('reveal-item');
                // Al terminar se limpia: sin transform residual (no rompe modales ni dropdowns)
                el.addEventListener('animationend', function clean(ev) {
                    if (ev.target !== el) return;
                    el.classList.remove('reveal-item');
                    el.style.removeProperty('--reveal-delay');
                    el.removeEventListener('animationend', clean);
                });
                i++;
            });
        });
        html.classList.add('ui-ready');
        return baseDelay + Math.min(i, maxSteps) * step;
    }

    /* =====================================================================
     * 6. CONTADORES Y GRÁFICAS
     * =================================================================== */
    function countUp(el, delay) {
        var target = parseFloat(el.getAttribute('data-count-to'));
        if (isNaN(target)) return;
        var decimals = parseInt(el.getAttribute('data-decimals') || '0', 10);
        var suffix = el.getAttribute('data-suffix') || '';
        var fmt = function (n) {
            return n.toLocaleString('es-MX', { minimumFractionDigits: decimals, maximumFractionDigits: decimals }) + suffix;
        };
        if (reduced()) { el.textContent = fmt(target); return; }
        el.textContent = fmt(0);
        var dur = 600;
        setTimeout(function () {
            var start = performance.now();
            (function tick(now) {
                var p = Math.min(1, (now - start) / dur);
                var eased = 1 - Math.pow(1 - p, 3);
                el.textContent = fmt(target * eased);
                if (p < 1) requestAnimationFrame(tick);
            })(start);
        }, delay);
    }

    var charts = [];

    function parseJSON(v, fallback) {
        try { return JSON.parse(v); } catch (e) { return fallback; }
    }

    function palette() {
        return {
            primary: cssVar('--brand-primary', '#0d6efd'),
            accent: cssVar('--brand-accent', '#60efff'),
            track: cssVar('--ui-track', '#e9eef5'),
            text: cssVar('--ui-text-muted', '#6c757d'),
            grid: cssVar('--ui-border', 'rgba(0,0,0,.08)'),
            font: cssVar('--brand-font', 'Segoe UI, sans-serif')
        };
    }

    function buildChart(canvas, animate) {
        if (!window.Chart) return null;
        var type = canvas.getAttribute('data-edu-chart');
        var c = palette();
        var anim = animate && !reduced();
        Chart.defaults.font.family = c.font;
        Chart.defaults.color = c.text;

        if (type === 'bar') {
            var values = parseJSON(canvas.getAttribute('data-values'), []);
            var max = parseFloat(canvas.getAttribute('data-max')) || undefined;
            return new Chart(canvas, {
                type: 'bar',
                data: {
                    labels: parseJSON(canvas.getAttribute('data-labels'), []),
                    datasets: [{
                        label: canvas.getAttribute('data-label') || '',
                        data: values,
                        backgroundColor: c.primary,
                        hoverBackgroundColor: c.accent,
                        borderRadius: 8,
                        borderSkipped: false,
                        maxBarThickness: 46
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    // Las barras crecen desde la base (eje en cero), una tras otra
                    animation: anim ? {
                        duration: 700,
                        easing: 'easeOutQuart',
                        delay: function (ctx) { return ctx.type === 'data' && ctx.mode === 'default' ? ctx.dataIndex * 60 : 0; }
                    } : false,
                    plugins: { legend: { display: false } },
                    scales: {
                        x: { grid: { display: false }, border: { display: false } },
                        y: { beginAtZero: true, suggestedMax: max, grid: { color: c.grid }, border: { display: false } }
                    }
                }
            });
        }

        if (type === 'gauge') {
            var value = Math.max(0, Math.min(100, parseFloat(canvas.getAttribute('data-value')) || 0));
            return new Chart(canvas, {
                type: 'doughnut',
                data: {
                    datasets: [{
                        data: [value, 100 - value],
                        backgroundColor: [c.primary, c.track],
                        borderWidth: 0,
                        borderRadius: [12, 0]
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    rotation: -90,        // empieza a la izquierda
                    circumference: 180,   // medio círculo
                    cutout: '78%',
                    // El arco se dibuja progresivamente de 0 al valor real
                    animation: anim ? { animateRotate: true, duration: 800, easing: 'easeOutCubic' } : false,
                    plugins: { legend: { display: false }, tooltip: { enabled: false } }
                }
            });
        }
        return null;
    }

    function initCharts(delay) {
        var canvases = document.querySelectorAll('canvas[data-edu-chart]');
        if (!canvases.length) return;
        var render = function (canvas) {
            setTimeout(function () {
                var ch = buildChart(canvas, true);
                if (ch) charts.push({ canvas: canvas, chart: ch });
            }, delay);
        };
        if ('IntersectionObserver' in window) {
            var io = new IntersectionObserver(function (entries) {
                entries.forEach(function (en) {
                    if (en.isIntersecting) { io.unobserve(en.target); render(en.target); }
                });
            }, { threshold: 0.1 });
            canvases.forEach(function (cv) { io.observe(cv); });
        } else {
            canvases.forEach(render);
        }

        // Al cambiar de tema se repintan sin animación con los colores nuevos
        document.addEventListener('edu:theme', function () {
            charts.forEach(function (item) {
                item.chart.destroy();
                item.chart = buildChart(item.canvas, false);
            });
        });
    }

    /* =====================================================================
     * ARRANQUE
     * =================================================================== */
    // Retira el skeleton con el que llegó la página (si venimos del menú)
    function clearArrivalSkeleton() {
        try { sessionStorage.removeItem('edu_nav'); } catch (e) { /* sin storage */ }
        html.classList.remove('is-loading-view', 'is-leaving');
    }

    // Se ejecuta en cuanto se carga este archivo (al final del <body>, antes que las librerías):
    // el contenido aparece sin esperar a Bootstrap, SweetAlert o Chart.js.
    // Adornos que solo deben verse una vez al día (confeti de cumpleaños, etc.)
    function initOncePerDay() {
        var hoy = new Date().toISOString().slice(0, 10);
        document.querySelectorAll('[data-once-per-day]').forEach(function (el) {
            var key = 'edu_' + el.getAttribute('data-once-per-day') + '_' + hoy;
            try {
                if (reduced() || localStorage.getItem(key)) { el.remove(); return; }
                localStorage.setItem(key, '1');
            } catch (e) { /* sin storage: se muestra */ }
            document.body.appendChild(el); // fuera de la topbar para cubrir toda la pantalla
            el.classList.add('is-playing');
            setTimeout(function () { el.remove(); }, 4000);
        });
    }

    function bootNow() {
        clearArrivalSkeleton();
        initOncePerDay();
        initSidebar();
        initIndicator();
        initTransitions();
        var introDelay = initIntro();
        staggerReveal(introDelay);
        document.querySelectorAll('[data-count-to]').forEach(function (el) { countUp(el, introDelay + 120); });
        return introDelay;
    }

    var introDelay = bootNow();

    // Lo que depende de librerías con defer (Bootstrap, Chart.js)
    function bootLibs() {
        initTooltips();
        initCharts(introDelay + 150);
    }
    if (document.readyState === 'loading') {
        document.addEventListener('DOMContentLoaded', bootLibs);
    } else {
        bootLibs();
    }

    // API pública mínima por si una vista carga contenido por AJAX
    window.EduUI = {
        showSkeleton: showSkeleton,
        reveal: function () { return staggerReveal(0); }
    };
})();
