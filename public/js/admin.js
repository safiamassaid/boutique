(function () {
    'use strict';

    var store = {
        get: function (k) { try { return window.localStorage.getItem(k); } catch (e) { return null; } },
        set: function (k, v) { try { window.localStorage.setItem(k, v); } catch (e) { /* stockage indisponible */ } }
    };

    // ---------- Confirmation avant suppression ----------
    document.querySelectorAll('form[data-confirm]').forEach(function (form) {
        form.addEventListener('submit', function (e) {
            if (!window.confirm(form.dataset.confirm)) e.preventDefault();
        });
    });

    // ---------- Aperçu instantané des images choisies ----------
    document.querySelectorAll('[data-preview-input]').forEach(function (input) {
        input.addEventListener('change', function () {
            var box = document.querySelector('[data-preview="' + input.dataset.previewInput + '"]');
            if (!box || !input.files || !input.files[0]) return;
            var reader = new FileReader();
            reader.onload = function (ev) { box.innerHTML = '<img src="' + ev.target.result + '" alt="">'; };
            reader.readAsDataURL(input.files[0]);
        });
    });

    // ---------- Menu latéral (mobile) ----------
    var burger = document.querySelector('[data-side-toggle]');
    if (burger) burger.addEventListener('click', function () { document.body.classList.toggle('side-open'); });
    document.querySelectorAll('[data-side-close]').forEach(function (el) {
        el.addEventListener('click', function () { document.body.classList.remove('side-open'); });
    });

    // ---------- « Paramètres du site » : menu déroulant mémorisé ----------
    var group = document.querySelector('[data-side-group]');
    if (group) {
        if (!group.hasAttribute('data-force-open') && store.get('admin.settingsOpen') === '1') group.open = true;
        group.addEventListener('toggle', function () { store.set('admin.settingsOpen', group.open ? '1' : '0'); });
    }

    // ---------- Onglets « Toutes / À traiter » des dernières commandes ----------
    document.querySelectorAll('[data-tabs]').forEach(function (box) {
        var buttons = box.querySelectorAll('[data-tab]');
        buttons.forEach(function (btn) {
            btn.addEventListener('click', function () {
                var tab = btn.dataset.tab;
                buttons.forEach(function (b) { b.classList.toggle('on', b === btn); });
                box.querySelectorAll('.orow').forEach(function (row) {
                    row.hidden = tab !== 'all' && row.dataset.status !== tab;
                });
                box.querySelectorAll('[data-tab-empty]').forEach(function (p) {
                    var any = box.querySelector('.orow:not([hidden])');
                    p.hidden = !(p.dataset.tabEmpty === tab && !any);
                });
            });
        });
    });

    // ---------- Pastilles de catégories du catalogue ----------
    document.querySelectorAll('[data-chips]').forEach(function (box) {
        var chips = box.querySelectorAll('[data-chip]');
        chips.forEach(function (chip) {
            chip.addEventListener('click', function () {
                chips.forEach(function (c) { c.classList.toggle('on', c === chip); });
                box.querySelectorAll('.prow').forEach(function (row) {
                    row.hidden = chip.dataset.chip !== 'all' && row.dataset.category !== chip.dataset.chip;
                });
            });
        });
    });

    // ---------- Notifications ----------
    var notif = document.querySelector('[data-notif]');
    if (notif) initNotifications(notif);

    function initNotifications(box) {
        var btn = box.querySelector('[data-notif-toggle]');
        var panel = box.querySelector('[data-notif-panel]');
        var badge = box.querySelector('[data-notif-badge]');
        var list = box.querySelector('[data-notif-list]');
        var pushBtn = box.querySelector('[data-push-toggle]');
        var lastOrder = parseInt(box.dataset.lastOrder, 10) || 0;
        var lastMessage = parseInt(box.dataset.lastMessage, 10) || 0;
        var baseTitle = document.title.replace(/^\(\d+\)\s*/, '');

        function setOpen(open) {
            panel.hidden = !open;
            btn.setAttribute('aria-expanded', open ? 'true' : 'false');
        }
        btn.addEventListener('click', function (e) { e.stopPropagation(); setOpen(panel.hidden); });
        document.addEventListener('click', function (e) { if (!box.contains(e.target)) setOpen(false); });
        document.addEventListener('keydown', function (e) { if (e.key === 'Escape') setOpen(false); });

        // Alertes du navigateur (même quand l'onglet est en arrière-plan)
        var canPush = 'Notification' in window && window.isSecureContext;
        function pushOn() { return canPush && Notification.permission === 'granted' && store.get('admin.push') !== '0'; }
        function renderPush() {
            if (!canPush) return;
            pushBtn.hidden = false;
            pushBtn.classList.toggle('on', pushOn());
            pushBtn.querySelector('span').textContent = pushOn() ? 'Alertes activées' : 'Activer les alertes';
        }
        if (pushBtn) {
            renderPush();
            pushBtn.addEventListener('click', function () {
                if (pushOn()) { store.set('admin.push', '0'); renderPush(); return; }
                store.set('admin.push', '1');
                if (Notification.permission === 'granted') { renderPush(); return; }
                Notification.requestPermission().then(renderPush);
            });
        }

        function setCount(n) {
            badge.textContent = n;
            badge.hidden = !n;
            document.title = (n ? '(' + n + ') ' : '') + baseTitle;
        }
        function setSideCount(selector, n) {
            var el = document.querySelector(selector);
            if (el) { el.textContent = n; el.hidden = !n; }
        }
        setCount(parseInt(box.dataset.count, 10) || 0);

        function alertNew(item, kind) {
            showToast(item.title, item.text, item.url, kind === 'order' ? 'Voir la commande' : 'Lire le message');
            beep();
            box.classList.remove('notif--ring');
            void box.offsetWidth; // relance l'animation
            box.classList.add('notif--ring');
            if (pushOn()) {
                try {
                    var n = new Notification(item.title, { body: item.text, tag: kind + '-' + item.id });
                    n.onclick = function () { window.focus(); window.location.href = item.url; };
                } catch (e) { /* ignoré */ }
            }
        }

        function poll() {
            fetch(box.dataset.url, { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.ok ? r.json() : null; })
                .then(function (data) {
                    if (!data) return;
                    setCount(data.count);
                    setSideCount('[data-count-orders]', data.new_orders);
                    setSideCount('[data-count-messages]', data.unread);
                    if (panel.hidden) list.innerHTML = data.html;
                    if (data.last_order && data.last_order.id > lastOrder) alertNew(data.last_order, 'order');
                    else if (data.last_message && data.last_message.id > lastMessage) alertNew(data.last_message, 'message');
                    lastOrder = Math.max(lastOrder, data.last_order ? data.last_order.id : 0);
                    lastMessage = Math.max(lastMessage, data.last_message ? data.last_message.id : 0);
                })
                .catch(function () { /* hors ligne : on réessaiera */ });
        }
        window.setInterval(poll, 30000);
        document.addEventListener('visibilitychange', function () { if (!document.hidden) poll(); });
    }

    function showToast(title, text, url, linkLabel) {
        var wrap = document.getElementById('toasts');
        if (!wrap) return;
        var t = document.createElement('div');
        t.className = 'toast';
        t.setAttribute('role', 'status');
        var ico = document.querySelector('[data-notif-toggle] svg');
        t.innerHTML = '<span class="toast__ico">' + (ico ? ico.outerHTML : '') + '</span><div><strong></strong><small></small><a></a></div><button type="button" aria-label="Fermer">×</button>';
        t.querySelector('strong').textContent = title;
        t.querySelector('small').textContent = text;
        var a = t.querySelector('a');
        a.textContent = linkLabel; a.href = url;
        t.querySelector('button').addEventListener('click', function () { t.remove(); });
        wrap.appendChild(t);
        window.setTimeout(function () { t.remove(); }, 12000);
    }

    // Petit « ding » (le navigateur l'autorise après un premier clic sur la page)
    function beep() {
        try {
            var Ctx = window.AudioContext || window.webkitAudioContext;
            if (!Ctx) return;
            var ctx = beep.ctx || (beep.ctx = new Ctx());
            [880, 1320].forEach(function (freq, i) {
                var o = ctx.createOscillator(), g = ctx.createGain(), t0 = ctx.currentTime + i * 0.16;
                o.type = 'sine'; o.frequency.value = freq;
                g.gain.setValueAtTime(0.0001, t0);
                g.gain.exponentialRampToValueAtTime(0.18, t0 + 0.02);
                g.gain.exponentialRampToValueAtTime(0.0001, t0 + 0.32);
                o.connect(g).connect(ctx.destination);
                o.start(t0); o.stop(t0 + 0.34);
            });
        } catch (e) { /* son indisponible */ }
    }

    // ---------- Éditeur de description : gras, italique, listes ----------
    var toolbarTpl = document.getElementById('rte-toolbar');
    document.querySelectorAll('textarea[data-rich]').forEach(function (ta) { if (toolbarTpl) richEditor(ta); });

    function escapeHtml(s) {
        return s.replace(/&/g, '&amp;').replace(/</g, '&lt;').replace(/>/g, '&gt;');
    }
    // Ancien texte simple : chaque paragraphe devient <p>, les retours à la ligne <br>
    function toHtml(value) {
        if (/<\s*\/?\s*(p|div|br|strong|b|em|i|u|ul|ol|li|h[1-6])\b/i.test(value)) return value;
        return value.trim() === '' ? '' : value.trim().split(/\n{2,}/).map(function (p) {
            return '<p>' + escapeHtml(p).replace(/\n/g, '<br>') + '</p>';
        }).join('');
    }

    function richEditor(ta) {
        var wrap = document.createElement('div');
        wrap.className = 'rte';
        var bar = toolbarTpl.content.firstElementChild.cloneNode(true);
        var area = document.createElement('div');
        area.className = 'rte__area';
        area.contentEditable = 'true';
        area.setAttribute('role', 'textbox');
        area.setAttribute('aria-multiline', 'true');
        if (ta.dir) area.dir = ta.dir;
        if (ta.dataset.placeholder) area.dataset.placeholder = ta.dataset.placeholder;
        area.innerHTML = toHtml(ta.value);
        wrap.appendChild(bar);
        wrap.appendChild(area);
        ta.parentNode.insertBefore(wrap, ta);
        ta.hidden = true;

        function sync() {
            var html = area.innerHTML.trim();
            ta.value = area.textContent.trim() === '' && !/<li/i.test(html) ? '' : html;
        }
        function refresh() {
            bar.querySelectorAll('[data-cmd]').forEach(function (b) {
                var cmd = b.dataset.cmd, on = false;
                try {
                    if (cmd === 'heading') on = /^h[1-6]$/i.test(document.queryCommandValue('formatBlock'));
                    else if (cmd !== 'clear') on = document.queryCommandState(cmd);
                } catch (e) { /* ignoré */ }
                b.classList.toggle('on', on && area.contains(document.getSelection().anchorNode));
            });
        }

        bar.addEventListener('mousedown', function (e) { if (e.target.closest('button')) e.preventDefault(); });
        bar.addEventListener('click', function (e) {
            var b = e.target.closest('[data-cmd]');
            if (!b) return;
            area.focus();
            try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (err) { /* ignoré */ }
            var cmd = b.dataset.cmd;
            if (cmd === 'heading') {
                var isHeading = /^h[1-6]$/i.test(document.queryCommandValue('formatBlock'));
                document.execCommand('formatBlock', false, isHeading ? 'p' : 'h3');
            } else if (cmd === 'clear') {
                document.execCommand('removeFormat');
                document.execCommand('formatBlock', false, 'p');
            } else {
                document.execCommand(cmd);
            }
            sync(); refresh();
        });
        area.addEventListener('focus', function () {
            try { document.execCommand('defaultParagraphSeparator', false, 'p'); } catch (err) { /* ignoré */ }
        });
        area.addEventListener('input', sync);
        area.addEventListener('keyup', refresh);
        area.addEventListener('mouseup', refresh);
        // Collage : texte seul, pour ne pas importer les couleurs et polices d'un autre site
        area.addEventListener('paste', function (e) {
            var text = (e.clipboardData || window.clipboardData).getData('text/plain');
            if (!text) return;
            e.preventDefault();
            document.execCommand('insertText', false, text);
        });
        if (ta.form) ta.form.addEventListener('submit', sync);
        sync();
    }
})();
