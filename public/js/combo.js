/*
 * Listes déroulantes avec recherche (site et tableau de bord).
 * Chaque <select> garde son apparence et reste le vrai champ du formulaire :
 * on remplace seulement la liste qui s'ouvre par une liste avec un champ de recherche.
 * Recherche sans accents ni majuscules (« bejaia » trouve « Béjaïa »), en arabe aussi,
 * et par numéro (« 16 » trouve « 16 - Alger »). Exclure un select : data-no-combo.
 */
(function () {
    'use strict';

    var LABELS = {
        fr: { search: 'Rechercher…', empty: 'Aucun résultat', close: 'Fermer' },
        en: { search: 'Search…', empty: 'No results', close: 'Close' },
        ar: { search: 'بحث…', empty: 'لا توجد نتائج', close: 'إغلاق' }
    };
    var lang = (document.documentElement.lang || 'fr').slice(0, 2);
    var T = LABELS[lang] || LABELS.fr;
    var uid = 0;
    var current = null; // liste ouverte

    // Texte « normalisé » pour la recherche : minuscules, sans accents ni signes arabes
    function norm(s) {
        return String(s || '').toLowerCase()
            .normalize('NFD').replace(/[̀-ًͯ-ٰٟ]/g, '')
            .replace(/[أإآ]/g, 'ا').replace(/ة/g, 'ه').replace(/ى/g, 'ي')
            .replace(/[’'`\-_.,()]/g, ' ').replace(/\s+/g, ' ').trim();
    }

    function svg(path) {
        return '<svg width="16" height="16" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" aria-hidden="true">' + path + '</svg>';
    }

    function labelOf(select) {
        var label = select.closest('label');
        var span = label && label.querySelector('span');
        var text = select.getAttribute('aria-label') || (span ? span.textContent : '');
        return text.replace(/\*|\(.*?\)/g, '').trim();
    }

    function enhance(select) {
        if (select.dataset.comboReady) return;
        select.dataset.comboReady = '1';

        // Zone cliquable posée sur le select (le menu natif ne s'ouvre plus)
        var parent = select.parentNode;
        var wrap;
        if (parent.classList && parent.classList.contains('select')) {
            wrap = parent; // site : <span class="select"> existe déjà
        } else {
            // Champ de formulaire (pleine largeur) ou petit filtre dans une barre d'outils
            wrap = document.createElement('span');
            wrap.className = select.closest('.field') ? 'combo combo--block' : 'combo combo--inline';
            parent.insertBefore(wrap, select);
            wrap.appendChild(select);
        }
        wrap.classList.add('combo');
        var hit = document.createElement('span');
        hit.className = 'combo__hit';
        hit.setAttribute('aria-hidden', 'true');
        wrap.appendChild(hit);

        hit.addEventListener('click', function (e) {
            e.preventDefault(); // sinon le <label> parent redonne le focus au select
            if (select.disabled) return;
            current && current.select === select ? close() : open(select, '');
        });
        select.addEventListener('mousedown', function (e) { e.preventDefault(); });
        select.addEventListener('keydown', function (e) {
            if (e.ctrlKey || e.metaKey || e.altKey && e.key !== 'ArrowDown') return;
            if (['Enter', ' ', 'ArrowDown', 'ArrowUp', 'F4'].indexOf(e.key) !== -1 || e.key.length === 1) {
                e.preventDefault();
                open(select, e.key.length === 1 && e.key !== ' ' ? e.key : '');
            }
        });
    }

    function open(select, query) {
        close();
        var id = 'combo-' + (++uid);
        var narrow = window.matchMedia('(max-width: 640px)').matches;
        var veil = null;
        if (narrow) {
            veil = document.createElement('div');
            veil.className = 'combo-veil';
            document.body.appendChild(veil);
        }
        var pop = document.createElement('div');
        pop.className = 'combo-pop' + (narrow ? ' combo-pop--sheet' : '');
        pop.innerHTML =
            '<div class="combo-pop__head"><strong></strong><button type="button" aria-label="' + T.close + '">' + svg('<path d="M18 6 6 18"/><path d="m6 6 12 12"/>') + '</button></div>' +
            '<label class="combo-pop__search">' + svg('<circle cx="11" cy="11" r="8"/><path d="m21 21-4.3-4.3"/>') +
            '<input type="search" autocomplete="off" spellcheck="false" role="combobox" aria-expanded="true" aria-autocomplete="list" aria-controls="' + id + '" placeholder="' + T.search + '"></label>' +
            '<ul class="combo-pop__list" role="listbox" id="' + id + '"></ul>' +
            '<p class="combo-pop__empty" hidden>' + T.empty + '</p>';
        pop.querySelector('.combo-pop__head strong').textContent = labelOf(select);
        var input = pop.querySelector('input');
        var list = pop.querySelector('ul');
        var empty = pop.querySelector('.combo-pop__empty');

        // Options (le choix vide d'un champ obligatoire n'est pas proposé)
        var items = [];
        Array.prototype.forEach.call(select.options, function (opt, i) {
            if (opt.value === '' && select.required) return;
            var li = document.createElement('li');
            li.className = 'combo-pop__opt';
            li.id = id + '-' + i;
            li.setAttribute('role', 'option');
            li.textContent = opt.textContent;
            if (opt.value === '') li.classList.add('is-placeholder');
            if (opt.disabled) { li.classList.add('is-disabled'); li.setAttribute('aria-disabled', 'true'); }
            if (opt.selected && opt.value !== '') { li.classList.add('is-selected'); li.setAttribute('aria-selected', 'true'); }
            li.dataset.index = i;
            list.appendChild(li);
            var label = norm(opt.textContent);
            items.push({ li: li, opt: opt, pos: i, label: label, name: label.replace(/^\d+ /, ''), key: norm(opt.textContent + ' ' + opt.value) });
        });

        current = { select: select, pop: pop, veil: veil, input: input, list: list, items: items, active: null };
        document.body.appendChild(pop);
        var rect = select.getBoundingClientRect();
        if (!narrow && (rect.top < 0 || rect.bottom > window.innerHeight)) select.scrollIntoView({ block: 'center', behavior: 'instant' });
        place();
        input.value = query;
        filter();
        var sel = list.querySelector('.is-selected');
        setActive(query ? first() : (sel || first()));
        // Sur téléphone, le clavier ne s'ouvre d'office que pour les longues listes (wilayas…)
        if (!narrow || items.length > 8 || query) input.focus({ preventScroll: true });

        input.addEventListener('input', function () { filter(); setActive(first()); });
        input.addEventListener('keydown', function (e) {
            if (e.key === 'ArrowDown' || e.key === 'ArrowUp') {
                e.preventDefault();
                move(e.key === 'ArrowDown' ? 1 : -1);
            } else if (e.key === 'Enter') {
                e.preventDefault();
                if (current.active) choose(current.active);
            } else if (e.key === 'Escape') {
                e.preventDefault();
                close(true);
            } else if (e.key === 'Tab') {
                close(true);
            }
        });
        list.addEventListener('mousemove', function (e) {
            var li = e.target.closest('.combo-pop__opt');
            if (li && !li.hidden && li !== current.active) setActive(li, true);
        });
        list.addEventListener('click', function (e) {
            var li = e.target.closest('.combo-pop__opt');
            if (li) choose(li);
        });
        pop.querySelector('.combo-pop__head button').addEventListener('click', function () { close(true); });
        if (veil) veil.addEventListener('click', function () { close(true); });
        select.closest('.combo').classList.add('is-open');

        // Filtre puis classe : d'abord ce qui commence par le texte tapé (« b » → Batna, Béjaïa…),
        // puis un mot qui commence par lui (Oum El Bouaghi), puis le reste
        function filter() {
            var q = norm(input.value);
            var words = q.split(' ').filter(Boolean);
            var shown = 0;
            items.forEach(function (it) {
                var ok = words.every(function (w) { return it.key.indexOf(w) !== -1; });
                it.li.hidden = !ok;
                it.rank = !q ? 0 : (it.name.indexOf(q) === 0 || it.label.indexOf(q) === 0) ? 0 : (' ' + it.key).indexOf(' ' + words[0]) !== -1 ? 1 : 2;
                if (ok) shown++;
            });
            items.sort(function (a, b) { return a.rank - b.rank || a.pos - b.pos; });
            items.forEach(function (it) { list.appendChild(it.li); });
            empty.hidden = shown > 0;
        }
    }

    function visible() {
        return current.items.filter(function (it) { return !it.li.hidden && !it.li.classList.contains('is-disabled'); })
            .map(function (it) { return it.li; });
    }
    function first() { return visible()[0] || null; }

    function setActive(li, fromMouse) {
        if (current.active) current.active.classList.remove('is-active');
        current.active = li;
        if (!li) { current.input.removeAttribute('aria-activedescendant'); return; }
        li.classList.add('is-active');
        current.input.setAttribute('aria-activedescendant', li.id);
        if (!fromMouse) li.scrollIntoView({ block: 'nearest' });
    }

    function move(step) {
        var list = visible();
        if (!list.length) return;
        var i = list.indexOf(current.active);
        setActive(list[Math.max(0, Math.min(list.length - 1, i + step))]);
    }

    function choose(li) {
        if (li.classList.contains('is-disabled')) return;
        var select = current.select;
        var opt = select.options[+li.dataset.index];
        var changed = select.value !== opt.value;
        select.value = opt.value;
        close(true);
        if (changed) {
            select.dispatchEvent(new Event('input', { bubbles: true }));
            select.dispatchEvent(new Event('change', { bubbles: true }));
        }
    }

    // Position : sous le champ (ou au-dessus s'il n'y a pas la place) ; feuille plein écran sur téléphone
    function place(onScroll) {
        if (!current || current.veil) return;
        var r = current.select.getBoundingClientRect();
        if (onScroll && (r.bottom < 0 || r.top > window.innerHeight)) { close(); return; }
        var pop = current.pop;
        var width = Math.min(Math.max(r.width, 260), window.innerWidth - 16);
        var left = Math.min(Math.max(8, document.documentElement.dir === 'rtl' ? r.right - width : r.left), window.innerWidth - width - 8);
        var below = window.innerHeight - r.bottom - 12;
        var above = r.top - 12;
        var up = below < 260 && above > below;
        var room = Math.min(360, up ? above : below);
        pop.style.width = width + 'px';
        pop.style.left = left + 'px';
        pop.style.top = up ? '' : (r.bottom + 6) + 'px';
        pop.style.bottom = up ? (window.innerHeight - r.top + 6) + 'px' : '';
        current.list.style.maxHeight = Math.max(140, room - 60) + 'px';
    }

    function close(refocus) {
        if (!current) return;
        var c = current;
        current = null;
        c.pop.remove();
        if (c.veil) c.veil.remove();
        var wrap = c.select.closest('.combo');
        if (wrap) wrap.classList.remove('is-open');
        if (refocus) c.select.focus({ preventScroll: true });
    }

    document.addEventListener('mousedown', function (e) {
        if (current && !current.pop.contains(e.target) && !e.target.closest('.combo.is-open')) close();
    });
    window.addEventListener('resize', function () { if (current && !current.veil) place(); });
    window.addEventListener('scroll', function (e) {
        if (current && !current.pop.contains(e.target)) place(true);
    }, true);

    function init(root) {
        (root || document).querySelectorAll('select:not([multiple]):not([size]):not([data-no-combo])').forEach(enhance);
    }
    window.Combo = { init: init };
    if (document.readyState === 'loading') document.addEventListener('DOMContentLoaded', function () { init(); });
    else init();
})();
