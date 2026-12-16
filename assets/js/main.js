// Rendcoeur : petites améliorations, la page fonctionne aussi sans JavaScript.
(function () {
    'use strict';

    // Chaînes traduites, fournies par le PHP (views/layout.php).
    var i18n = {};
    try {
        i18n = JSON.parse(document.getElementById('i18n').textContent) || {};
    } catch (e) { /* bloc absent : valeurs par défaut */ }

    // Sélecteur de langue (<details>) : fermeture au clic extérieur et à Échap, aria-expanded à jour.
    document.querySelectorAll('[data-lang-menu]').forEach(function (menu) {
        var toggle = menu.querySelector('summary');
        function sync() { toggle.setAttribute('aria-expanded', menu.open ? 'true' : 'false'); }

        sync();
        menu.addEventListener('toggle', sync);
        document.addEventListener('click', function (event) {
            if (menu.open && !menu.contains(event.target)) {
                menu.open = false;
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && menu.open) {
                menu.open = false;
                toggle.focus();
            }
        });
    });

    // Apparition douce des blocs au défilement.
    var blocks = document.querySelectorAll('.reveal');
    if ('IntersectionObserver' in window) {
        var io = new IntersectionObserver(function (entries) {
            entries.forEach(function (entry) {
                if (entry.isIntersecting) {
                    entry.target.classList.add('is-in');
                    io.unobserve(entry.target);
                }
            });
        }, { rootMargin: '0px 0px -8% 0px' });
        blocks.forEach(function (el) { io.observe(el); });
    } else {
        blocks.forEach(function (el) { el.classList.add('is-in'); });
    }

    // Vidéo : rien n'est chargé depuis la plateforme (cookies) sans l'accord du visiteur.
    // Le choix est gardé dans ce navigateur, par plateforme, et peut être retiré sous la vidéo.
    // Sans stockage possible (navigation privée…), il ne vaut que pour la page en cours.
    document.querySelectorAll('[data-video]').forEach(function (box) {
        var key = 'rendcoeur.video-consent.' + box.getAttribute('data-video-provider');
        var player = box.querySelector('[data-video-player]');

        function stored() {
            try { return localStorage.getItem(key); } catch (e) { return null; }
        }
        function store(value) {
            try { localStorage.setItem(key, value); } catch (e) { /* choix non mémorisé */ }
        }

        function show(state, focus) {
            if (state !== 'playing') player.replaceChildren();
            box.setAttribute('data-state', state);
            if (focus) {
                var target = box.querySelector('.video__panel--' + state + ' button');
                if (target) target.focus();
            }
        }

        function play() {
            var iframe = document.createElement('iframe');
            iframe.src = box.getAttribute('data-video-embed');
            iframe.title = box.getAttribute('data-video-title') || i18n.videoTitle || '';
            iframe.allow = 'autoplay; encrypted-media; picture-in-picture; fullscreen';
            iframe.allowFullscreen = true;
            iframe.referrerPolicy = 'strict-origin-when-cross-origin';
            player.replaceChildren(iframe);
            show('playing', false);
            iframe.focus();
        }

        box.addEventListener('click', function (event) {
            var button = event.target.closest ? event.target.closest('button') : null;
            if (!button) return;
            if (button.hasAttribute('data-video-accept')) {
                store('accepted');
                play();
            } else if (button.hasAttribute('data-video-play')) {
                play();
            } else if (button.hasAttribute('data-video-refuse') || button.hasAttribute('data-video-withdraw')) {
                store('refused');
                show('refused', true);
            }
        });

        var choice = stored();
        show(choice === 'accepted' || choice === 'refused' ? choice : 'ask', false);
    });

    function fill(template, vars) {
        return String(template || '').replace(/\{(\w+)\}/g, function (all, name) {
            return name in vars ? vars[name] : all;
        });
    }

    // Visionneuse d'images (<dialog> natif) : Échap et clic hors de l'image ferment, flèches pour
    // l'image précédente / suivante, le focus revient sur l'élément qui l'a ouverte.
    // Navigateur sans <dialog> : null, les liens mènent simplement au fichier image.
    var lightbox = (function () {
        var dialog = document.querySelector('[data-lightbox]');
        if (!dialog || typeof dialog.showModal !== 'function') return null;

        var img = dialog.querySelector('[data-lightbox-img]');
        var altBox = dialog.querySelector('[data-lightbox-alt]');
        var count = dialog.querySelector('[data-lightbox-count]');
        var status = dialog.querySelector('[data-lightbox-status]');
        var prev = dialog.querySelector('[data-lightbox-prev]');
        var next = dialog.querySelector('[data-lightbox-next]');
        var items = [], index = 0, opener = null, onClose = null;

        function show(i) {
            index = (i + items.length) % items.length;
            var item = items[index];
            var vars = { n: index + 1, total: items.length, alt: item.alt };
            img.src = item.src;
            img.alt = item.alt;
            altBox.textContent = item.alt;
            count.textContent = items.length > 1 ? fill(i18n.lightboxCount, vars) : '';
            status.textContent = items.length > 1
                ? fill(item.alt ? i18n.lightboxStatusAlt : i18n.lightboxStatus, vars)
                : '';
        }

        prev.addEventListener('click', function () { show(index - 1); });
        next.addEventListener('click', function () { show(index + 1); });
        dialog.querySelector('[data-lightbox-close]').addEventListener('click', function () { dialog.close(); });
        dialog.addEventListener('click', function (event) {
            // Fond (le <dialog> lui-même) ou marge autour de l'image : fermeture.
            if (event.target === dialog || event.target.classList.contains('lightbox__figure')) dialog.close();
        });
        dialog.addEventListener('keydown', function (event) {
            if (items.length < 2) return;
            if (event.key === 'ArrowLeft') show(index - 1);
            else if (event.key === 'ArrowRight') show(index + 1);
            else return;
            event.preventDefault();
        });
        dialog.addEventListener('close', function () {
            document.documentElement.classList.remove('has-lightbox');
            img.removeAttribute('src');
            if (opener && document.contains(opener)) opener.focus({ preventScroll: true });
            var done = onClose;
            opener = onClose = null;
            if (done) done();
        });

        return {
            // items : [{src, alt}] ; from : élément qui reprend le focus ; closed : appelé à la fermeture.
            open: function (list, start, from, closed) {
                if (!list.length) return;
                items = list;
                opener = from;
                onClose = closed || null;
                prev.hidden = next.hidden = list.length < 2;
                show(start);
                document.documentElement.classList.add('has-lightbox');
                dialog.showModal();
            }
        };
    })();

    // Images d'un projet pour la visionneuse : image principale puis vignettes, dans l'ordre du panneau.
    function lightboxItems(panel) {
        if (!panel) return [];
        return Array.prototype.map.call(panel.querySelectorAll('[data-lightbox-item]'), function (link) {
            return { src: link.getAttribute('href'), alt: link.getAttribute('data-alt') || '', link: link };
        });
    }

    // Projets en accordéon de bandes : une bande ouverte, défilement automatique
    // (arrêté au survol, au focus, avec le bouton pause, pendant la visionneuse, ou si l'utilisateur réduit les animations).
    document.querySelectorAll('[data-bandes]').forEach(function (zone) {
        var list = zone.querySelector('.bandes');
        var tabs = Array.prototype.slice.call(zone.querySelectorAll('.bande'));
        var pauseBtn = zone.querySelector('[data-bandes-pause]');
        if (!tabs.length) return;

        var reduce = window.matchMedia('(prefers-reduced-motion: reduce)');
        var delay = (parseFloat(getComputedStyle(list).getPropertyValue('--b-duree')) || 4.5) * 1000;
        var current = 0, timer = null, held = false, stopped = false, visible = false, boxed = false;
        var openedAt = 0; // une bande qui vient de s'ouvrir (survol, toucher) ne lance pas la visionneuse au même clic

        function panelOf(tab) { return document.getElementById(tab.getAttribute('aria-controls')); }

        function open(i, focus) {
            var target = (i + tabs.length) % tabs.length;
            if (target !== current) openedAt = Date.now();
            current = target;
            tabs.forEach(function (tab, j) {
                var on = j === current;
                tab.classList.toggle('is-open', on);
                tab.setAttribute('aria-selected', on ? 'true' : 'false');
                tab.tabIndex = on ? 0 : -1;
                var panel = panelOf(tab);
                if (panel) panel.classList.toggle('is-active', on);
            });
            if (focus) tabs[current].focus();
            schedule();
        }

        function canPlay() { return !reduce.matches && !stopped && !held && !boxed && visible; }

        function schedule() {
            clearTimeout(timer);
            list.classList.remove('is-playing');
            if (!canPlay()) return;
            void list.offsetWidth; // relance l'animation de la barre de progression
            list.classList.add('is-playing');
            timer = setTimeout(function () { open(current + 1, false); }, delay);
        }

        function tabOf(node) { return node && node.closest ? node.closest('.bande') : null; }

        // Visionneuse ouverte : défilement en pause, repris à la fermeture.
        function enlarge(items, start, from) {
            if (!lightbox || !items.length) return;
            boxed = true;
            schedule();
            lightbox.open(items, start, from, function () { boxed = false; schedule(); });
        }

        // Bande fermée : elle s'ouvre. Bande déjà ouverte (clic, Entrée, Espace) : visionneuse sur son image principale.
        list.addEventListener('click', function (e) {
            var tab = tabOf(e.target);
            if (!tab) return;
            var i = tabs.indexOf(tab);
            var settled = e.detail === 0 || Date.now() - openedAt > 600; // e.detail 0 = clavier
            if (i === current && settled) enlarge(lightboxItems(panelOf(tab)), 0, tab);
            else open(i, false);
        });

        // Lien « Agrandir l'image principale » et vignettes du panneau.
        zone.addEventListener('click', function (e) {
            var link = e.target.closest ? e.target.closest('[data-lightbox-item]') : null;
            if (!link || !lightbox || e.button > 0 || e.ctrlKey || e.metaKey || e.shiftKey || e.altKey) return;
            var items = lightboxItems(link.closest('[data-lightbox-group]'));
            var start = items.map(function (item) { return item.link; }).indexOf(link);
            if (start < 0) return;
            e.preventDefault();
            enlarge(items, start, link);
        });
        list.addEventListener('mouseover', function (e) {
            var tab = tabOf(e.target);
            held = true;
            if (tab && tabs.indexOf(tab) !== current) open(tabs.indexOf(tab), false); else schedule();
        });
        list.addEventListener('mouseleave', function () {
            if (!list.contains(document.activeElement)) { held = false; schedule(); }
        });
        list.addEventListener('focusin', function () { held = true; schedule(); });
        list.addEventListener('focusout', function (e) {
            if (!list.contains(e.relatedTarget) && !list.matches(':hover')) { held = false; schedule(); }
        });
        list.addEventListener('keydown', function (e) {
            var keys = { ArrowRight: 1, ArrowDown: 1, ArrowLeft: -1, ArrowUp: -1 };
            if (e.key in keys) open(current + keys[e.key], true);
            else if (e.key === 'Home') open(0, true);
            else if (e.key === 'End') open(tabs.length - 1, true);
            else return;
            e.preventDefault();
        });

        if (pauseBtn) {
            pauseBtn.hidden = reduce.matches;
            pauseBtn.addEventListener('click', function () {
                stopped = !stopped;
                pauseBtn.setAttribute('aria-pressed', stopped ? 'true' : 'false');
                schedule();
            });
        }
        reduce.addEventListener('change', function () {
            if (pauseBtn) pauseBtn.hidden = reduce.matches;
            schedule();
        });

        // Ne défile que lorsque les bandes sont à l'écran.
        if ('IntersectionObserver' in window) {
            new IntersectionObserver(function (entries) {
                visible = entries[0].isIntersecting;
                schedule();
            }, { threshold: 0.4 }).observe(list);
        }

        open(0, false);
    });

    // Après un envoi du formulaire : annoncer et montrer le résultat.
    var status = document.querySelector('[data-form-status]');
    if (status) {
        var firstError = document.querySelector('.contact__form [aria-invalid="true"]');
        (firstError || status).focus({ preventScroll: true });
        status.scrollIntoView({ block: 'center' });
    }
})();
