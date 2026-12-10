/* Site public vivant : en-tête, révélations, compteurs, mots rotatifs, étincelles. Aucune dépendance. */
(function () {
    'use strict';
    var reduce = window.matchMedia && matchMedia('(prefers-reduced-motion: reduce)').matches;
    var coarse = window.matchMedia && matchMedia('(pointer: coarse)').matches;
    var $ = function (s, r) { return (r || document).querySelector(s); };
    var $$ = function (s, r) { return [].slice.call((r || document).querySelectorAll(s)); };

    /* ── En-tête : ombre au défilement, masquage en descente, progression de lecture ── */
    var header = $('#plHeader'), bar = $('.pl-progress span'), lastY = window.scrollY, ticking = false;
    function onScroll() {
        var y = window.scrollY, h = document.documentElement.scrollHeight - window.innerHeight;
        if (header) {
            header.classList.toggle('is-scrolled', y > 24);
            var menuOpen = header.classList.contains('menu-open');
            header.classList.toggle('is-hidden', !menuOpen && y > 400 && y > lastY + 6);
            if (y < lastY - 6) header.classList.remove('is-hidden');
        }
        if (bar && h > 0) bar.style.transform = 'scaleX(' + Math.min(1, y / h).toFixed(4) + ')';
        lastY = y; ticking = false;
    }
    window.addEventListener('scroll', function () { if (!ticking) { ticking = true; requestAnimationFrame(onScroll); } }, { passive: true });
    onScroll();

    /* ── Menu mobile ── */
    var burger = $('#plBurger'), nav = $('#plNav');
    function closeMenu() {
        if (!burger || !nav) return;
        burger.setAttribute('aria-expanded', 'false'); burger.setAttribute('aria-label', 'Ouvrir le menu');
        nav.classList.remove('is-open'); header && header.classList.remove('menu-open');
    }
    if (burger && nav) {
        burger.addEventListener('click', function () {
            var open = burger.getAttribute('aria-expanded') !== 'true';
            burger.setAttribute('aria-expanded', String(open)); burger.setAttribute('aria-label', open ? 'Fermer le menu' : 'Ouvrir le menu');
            nav.classList.toggle('is-open', open); header && header.classList.toggle('menu-open', open);
        });
        nav.addEventListener('click', function (e) { if (e.target.closest('a')) closeMenu(); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') closeMenu(); });
        window.addEventListener('resize', function () { if (window.innerWidth > 767) closeMenu(); });
    }

    /* ── Compteurs : <span data-count="120" data-suffix="+"> ── */
    function countUp(el) {
        var target = parseFloat(el.getAttribute('data-count')), suffix = el.getAttribute('data-suffix') || '';
        if (!isFinite(target) || reduce) { el.textContent = (isFinite(target) ? target.toLocaleString('fr-FR') : el.textContent) + suffix; return; }
        var t0 = null, dur = 1600;
        (function step(ts) {
            if (t0 === null) t0 = ts;
            var p = Math.min(1, (ts - t0) / dur), e = p === 1 ? 1 : 1 - Math.pow(2, -10 * p);
            el.textContent = Math.round(target * e).toLocaleString('fr-FR') + suffix;
            if (p < 1) requestAnimationFrame(step);
        })(performance.now());
    }

    /* ── Apparition au défilement (décalage automatique dans un même groupe) ── */
    var items = $$('[data-reveal]');
    items.forEach(function (el) {
        var group = el.closest('[data-stagger]');
        if (group && !el.style.getPropertyValue('--delay')) {
            var idx = $$('[data-reveal]', group).indexOf(el);
            el.style.setProperty('--delay', (Math.min(idx, 8) * 0.09).toFixed(2) + 's');
        }
    });
    if (reduce || !('IntersectionObserver' in window)) {
        items.forEach(function (el) { el.classList.add('is-in'); });
        $$('[data-count]').forEach(countUp);
    } else {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (en) {
                if (!en.isIntersecting) return;
                en.target.classList.add('is-in');
                $$('[data-count]', en.target).forEach(countUp);
                if (en.target.hasAttribute('data-count')) countUp(en.target);
                io.unobserve(en.target);
            });
        }, { threshold: 0.15, rootMargin: '0px 0px -6% 0px' });
        items.forEach(function (el) { io.observe(el); });
        $$('[data-count]').forEach(function (el) { if (!el.closest('[data-reveal]') && !el.hasAttribute('data-reveal')) io.observe(el); });
    }

    /* ── Mots rotatifs du titre : data-words="paisible|confortable|…" ── */
    $$('.pl-rotor').forEach(function (box) {
        var words = (box.getAttribute('data-words') || '').split('|').filter(Boolean), span = $('span', box);
        if (!span || words.length < 2 || reduce) return;
        var i = 0;
        setInterval(function () {
            span.classList.add('is-out');
            setTimeout(function () {
                i = (i + 1) % words.length; span.textContent = words[i];
                span.classList.remove('is-out'); span.classList.add('is-pre');
                void span.offsetWidth; span.classList.remove('is-pre');
            }, 450);
        }, 2600);
    });

    /* ── Étincelles dorées du héros ── */
    var sp = $('.pl-sparkles');
    if (sp && !reduce) {
        for (var n = 0; n < (coarse ? 10 : 22); n++) {
            var s = document.createElement('i');
            s.style.left = (Math.random() * 100).toFixed(1) + '%';
            s.style.bottom = (-Math.random() * 20).toFixed(1) + '%';
            s.style.animationDuration = (7 + Math.random() * 9).toFixed(1) + 's';
            s.style.animationDelay = (-Math.random() * 12).toFixed(1) + 's';
            s.style.width = s.style.height = (2 + Math.random() * 4).toFixed(1) + 'px';
            sp.appendChild(s);
        }
    }

    /* ── Parallaxe douce des halos du héros ── */
    var hero = $('.pl-hero');
    if (hero && !reduce && !coarse) {
        var orbs = $$('.pl-orbs i', hero);
        hero.addEventListener('pointermove', function (e) {
            var r = hero.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
            orbs.forEach(function (o, i) { var k = (i + 1) * 14; o.style.translate = (x * k) + 'px ' + (y * k) + 'px'; });
        });
    }

    /* ── Inclinaison 3D des cartes : class="pl-tilt" ── */
    if (!reduce && !coarse) {
        $$('.pl-tilt').forEach(function (card) {
            card.addEventListener('pointermove', function (e) {
                var r = card.getBoundingClientRect(), x = (e.clientX - r.left) / r.width - .5, y = (e.clientY - r.top) / r.height - .5;
                card.style.transform = 'perspective(900px) rotateY(' + (x * 7).toFixed(2) + 'deg) rotateX(' + (-y * 7).toFixed(2) + 'deg) translateY(-6px)';
            });
            card.addEventListener('pointerleave', function () { card.style.transform = ''; });
        });
    }

    /* ── Formulaire de recherche : dates cohérentes ── */
    var arr = $('[data-arrival]'), dep = $('[data-departure]');
    if (arr && dep) {
        var iso = function (d) { var z = function (n) { return String(n).padStart(2, '0'); }; return d.getFullYear() + '-' + z(d.getMonth() + 1) + '-' + z(d.getDate()); };
        var today = new Date(); arr.min = iso(today);
        var sync = function () {
            if (!arr.value) return;
            var next = new Date(arr.value + 'T00:00:00'); next.setDate(next.getDate() + 1);
            dep.min = iso(next);
            if (!dep.value || dep.value < dep.min) dep.value = iso(next);
        };
        arr.addEventListener('change', sync);
        if (!arr.value) { arr.value = iso(today); } sync();
    }

    /* ── Défilement fluide pour les ancres internes (compense l'en-tête) ── */
    document.addEventListener('click', function (e) {
        var a = e.target.closest('a[href^="#"]');
        if (!a || a.getAttribute('href').length < 2) return;
        var t = document.getElementById(a.getAttribute('href').slice(1));
        if (!t) return;
        e.preventDefault();
        window.scrollTo({ top: t.getBoundingClientRect().top + window.scrollY - 76, behavior: reduce ? 'auto' : 'smooth' });
    });
})();
