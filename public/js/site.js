// ===== Site public : filtres, galerie, panier =====
// Sans JavaScript, tout continue de fonctionner (liens et formulaires classiques).
// Le menu mobile est la barre d'onglets du bas : de simples liens, sans script.
(function () {
    var toasts = document.getElementById('toasts');
    var labels = toasts ? toasts.dataset : {};

    // --- Filtres des coups de cœur (par catégorie) ---
    document.querySelectorAll('[data-filter-for]').forEach(function (bar) {
        var grid = document.getElementById(bar.dataset.filterFor);
        if (!grid) return;
        bar.hidden = false;
        bar.addEventListener('click', function (e) {
            var chip = e.target.closest('[data-filter-value]');
            if (!chip) return;
            bar.querySelectorAll('.chip').forEach(function (c) { c.classList.toggle('on', c === chip); });
            grid.querySelectorAll('[data-category]').forEach(function (card) {
                card.hidden = chip.dataset.filterValue !== '' && card.dataset.category !== chip.dataset.filterValue;
            });
        });
    });

    // --- Galerie de la fiche produit ---
    var mainImg = document.getElementById('main-img');
    document.querySelectorAll('[data-gallery-src]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (mainImg) mainImg.src = btn.dataset.gallerySrc;
            document.querySelectorAll('[data-gallery-src]').forEach(function (b) { b.classList.toggle('on', b === btn); });
        });
    });

    // --- Notifications ---
    function toast(message, ok) {
        if (!toasts) return;
        var el = document.createElement('div');
        el.className = 'toast' + (ok ? '' : ' toast--ko');
        var txt = document.createElement('span');
        var tpl = document.getElementById(ok ? 'toast-icon-ok' : 'toast-icon-ko');
        if (tpl) txt.appendChild(tpl.content.cloneNode(true));
        txt.appendChild(document.createTextNode(message));
        el.appendChild(txt);
        if (ok && toasts.dataset.cartUrl) {
            var link = document.createElement('a');
            link.href = toasts.dataset.cartUrl;
            link.textContent = labels.labelCart || 'Voir le panier';
            el.appendChild(link);
        }
        toasts.innerHTML = '';
        toasts.appendChild(el);
    }

    // --- Fenêtre « Ajouté à votre panier » ---
    var modal = document.getElementById('cart-modal');
    var lastFocus = null;

    function openCartModal(data) {
        if (!modal) return false;
        var item = data.item;
        var img = modal.querySelector('[data-m-img]');
        img.innerHTML = '';
        if (item.image) {
            var el = document.createElement('img');
            el.src = item.image; el.alt = '';
            img.appendChild(el);
        } else {
            img.textContent = item.initial || '';
        }
        modal.querySelector('[data-m-name]').textContent = item.name;
        modal.querySelector('[data-m-qty]').textContent = item.qty;
        var price = modal.querySelector('[data-m-price]');
        price.textContent = item.price || '';
        price.hidden = !item.price;
        var ship = modal.querySelector('[data-m-ship]');
        ship.hidden = !item.shipping;
        ship.querySelector('span').textContent = item.shipping || '';
        modal.querySelector('[data-m-count]').textContent = data.count_label || '';
        var sub = modal.querySelector('[data-m-subtotal]');
        sub.textContent = data.subtotal || '';
        // Message particulier (quantité ajustée au stock…)
        var msg = modal.querySelector('[data-m-msg]');
        var adjusted = !!data.adjusted;
        msg.textContent = adjusted ? data.message : '';
        msg.hidden = !adjusted;

        lastFocus = document.activeElement;
        modal.hidden = false;
        document.documentElement.classList.add('modal-open');
        window.requestAnimationFrame(function () { modal.classList.add('is-open'); });
        var primary = modal.querySelector('.cart-modal__actions .btn');
        if (primary) primary.focus();
        return true;
    }

    function closeCartModal() {
        if (!modal || modal.hidden) return;
        modal.classList.remove('is-open');
        document.documentElement.classList.remove('modal-open');
        window.setTimeout(function () { modal.hidden = true; }, 180);
        if (lastFocus && lastFocus.focus) lastFocus.focus();
    }

    if (modal) {
        modal.addEventListener('click', function (e) {
            if (e.target.closest('[data-modal-close]')) closeCartModal();
        });
        document.addEventListener('keydown', function (e) {
            if (modal.hidden) return;
            if (e.key === 'Escape') closeCartModal();
            if (e.key === 'Tab') { // garde le focus dans la fenêtre
                var f = modal.querySelectorAll('a[href], button:not([disabled])');
                var first = f[0], last = f[f.length - 1];
                if (e.shiftKey && document.activeElement === first) { e.preventDefault(); last.focus(); }
                else if (!e.shiftKey && document.activeElement === last) { e.preventDefault(); first.focus(); }
            }
        });
    }

    function setCount(count) {
        document.querySelectorAll('[data-cart-count]').forEach(function (el) {
            el.textContent = count;
            el.hidden = !count;
        });
        // Panier de l'entête (ordinateur) et onglet Panier de la barre du bas (mobile)
        document.querySelectorAll('.cart-btn, .tabbar__ico--cart').forEach(function (btn) {
            btn.classList.remove('bump');
            void btn.offsetWidth; // relance l'animation
            btn.classList.add('bump');
        });
    }

    // --- Boutons − / + autour d'un champ quantité ---
    document.addEventListener('click', function (e) {
        var btn = e.target.closest('[data-step]');
        if (!btn) return;
        var input = btn.parentNode.querySelector('input[type=number]');
        var min = parseInt(input.min, 10) || 1;
        var max = parseInt(input.max, 10) || 99;
        var value = Math.min(max, Math.max(min, (parseInt(input.value, 10) || min) + parseInt(btn.dataset.step, 10)));
        if (String(value) === input.value) return;
        input.value = value;
        input.dispatchEvent(new Event('change', { bubbles: true }));
    });

    // Page panier : la quantité est enregistrée dès qu'elle change
    var timer;
    document.addEventListener('change', function (e) {
        if (!e.target.matches('input[data-autosubmit]')) return;
        clearTimeout(timer);
        var form = e.target.form;
        timer = setTimeout(function () { form.submit(); }, 350);
    });

    // --- Ajout au panier sans quitter la page ---
    document.addEventListener('submit', function (e) {
        var form = e.target;
        if (!form.matches('[data-cart-add]') || !window.fetch || !window.FormData) return;
        e.preventDefault();
        var button = form.querySelector('button:not([type=button])');
        if (button) button.disabled = true;

        fetch(form.action, {
            method: 'POST',
            body: new FormData(form),
            credentials: 'same-origin',
            headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }
        }).then(function (res) {
            if (res.status === 419) {
                toast(labels.labelExpired || 'La page a expiré, rechargez-la puis réessayez.', false);
                return;
            }
            return res.json().then(function (data) {
                if (typeof data.count === 'number') setCount(data.count);
                if (res.ok && data.item && openCartModal(data)) return;
                toast(data.message || labels.labelError || 'Une erreur est survenue.', res.ok);
            });
        }).catch(function () {
            form.submit(); // repli : envoi classique du formulaire
        }).then(function () {
            if (button) button.disabled = false;
        });
    });
    // --- Bon de commande en PDF (page de remerciement) ---
    // Les deux bibliothèques ne sont chargées qu'au clic, depuis cdnjs.
    var PDF_LIBS = [
        'https://cdnjs.cloudflare.com/ajax/libs/html2canvas/1.4.1/html2canvas.min.js',
        'https://cdnjs.cloudflare.com/ajax/libs/jspdf/2.5.1/jspdf.umd.min.js'
    ];

    function loadScript(src) {
        return new Promise(function (resolve, reject) {
            if (document.querySelector('script[src="' + src + '"]')) return resolve();
            var s = document.createElement('script');
            s.src = src; s.async = true; s.crossOrigin = 'anonymous';
            s.onload = resolve; s.onerror = reject;
            document.head.appendChild(s);
        });
    }

    // html2canvas ne comprend pas les couleurs modernes (color-mix…) : on les convertit en rgba
    var colorCtx = null;
    function toRgba(value) {
        if (!value || value === 'transparent' || /^rgba?\(/.test(value)) return value;
        if (!colorCtx) {
            var c = document.createElement('canvas');
            c.width = c.height = 1;
            colorCtx = c.getContext('2d', { willReadFrequently: true });
        }
        colorCtx.clearRect(0, 0, 1, 1);
        colorCtx.fillStyle = '#000';
        colorCtx.fillStyle = value;
        colorCtx.fillRect(0, 0, 1, 1);
        var d = colorCtx.getImageData(0, 0, 1, 1).data;
        return 'rgba(' + d[0] + ',' + d[1] + ',' + d[2] + ',' + (d[3] / 255).toFixed(3) + ')';
    }

    function flattenStyles(source, copy) {
        var props = ['color', 'backgroundColor', 'borderTopColor', 'borderRightColor', 'borderBottomColor', 'borderLeftColor', 'textDecorationColor', 'fill', 'stroke'];
        var src = [source].concat(Array.prototype.slice.call(source.querySelectorAll('*')));
        var dst = [copy].concat(Array.prototype.slice.call(copy.querySelectorAll('*')));
        src.forEach(function (el, i) {
            var cs = window.getComputedStyle(el), out = dst[i];
            if (!out) return;
            props.forEach(function (p) {
                var v = cs[p];
                if (v && v !== 'none' && !/^url/.test(v)) out.style[p] = toRgba(v);
            });
            out.style.boxShadow = 'none';
            out.style.textShadow = 'none';
            if (cs.backgroundImage && cs.backgroundImage !== 'none' && !/^url\(/.test(cs.backgroundImage)) out.style.backgroundImage = 'none';
        });
    }

    function receiptToPdf(selector, filename) {
        var source = document.querySelector(selector);
        if (!source) return Promise.reject(new Error('reçu introuvable'));
        return Promise.all(PDF_LIBS.map(loadScript)).then(function () {
            return document.fonts && document.fonts.ready ? document.fonts.ready : null;
        }).then(function () {
            // Copie hors écran, à la largeur d'une page A4 : même rendu sur téléphone et sur ordinateur
            var holder = document.createElement('div');
            holder.className = 'pdf-holder';
            holder.setAttribute('dir', document.documentElement.dir || 'ltr');
            var copy = source.cloneNode(true);
            copy.removeAttribute('id');
            copy.classList.add('receipt--pdf');
            holder.appendChild(copy);
            document.body.appendChild(holder);
            flattenStyles(source, copy);
            return window.html2canvas(copy, { scale: 2, backgroundColor: '#ffffff', useCORS: true, logging: false })
                .then(function (canvas) {
                    holder.remove();
                    var PDF = window.jspdf.jsPDF;
                    var pdf = new PDF({ orientation: 'p', unit: 'mm', format: 'a4', compress: true });
                    var margin = 10, pageW = 210 - margin * 2, pageH = 297 - margin * 2;
                    var pxPerMm = canvas.width / pageW;
                    var sliceH = Math.floor(pageH * pxPerMm);
                    for (var y = 0, page = 0; y < canvas.height; y += sliceH, page++) {
                        var h = Math.min(sliceH, canvas.height - y);
                        var part = document.createElement('canvas');
                        part.width = canvas.width; part.height = h;
                        part.getContext('2d').drawImage(canvas, 0, y, canvas.width, h, 0, 0, canvas.width, h);
                        if (page > 0) pdf.addPage();
                        pdf.addImage(part.toDataURL('image/jpeg', 0.92), 'JPEG', margin, margin, pageW, h / pxPerMm);
                    }
                    pdf.save(filename);
                }, function (err) { holder.remove(); throw err; });
        });
    }

    document.querySelectorAll('[data-pdf]').forEach(function (btn) {
        btn.addEventListener('click', function () {
            if (btn.disabled) return;
            var label = btn.querySelector('span');
            var initial = label ? label.textContent : '';
            btn.disabled = true;
            btn.classList.add('is-busy');
            if (label) label.textContent = btn.dataset.pdfBusy || initial;
            receiptToPdf(btn.dataset.pdf, btn.dataset.pdfName || 'commande.pdf').catch(function () {
                // Repli : impression du bon de commande (« Enregistrer au format PDF »)
                toast(btn.dataset.pdfFail || '', false);
                window.print();
            }).then(function () {
                btn.disabled = false;
                btn.classList.remove('is-busy');
                if (label) label.textContent = initial;
            });
        });
    });
    // --- Page de commande : mode de livraison, bureaux de la wilaya, total en direct ---
    var checkout = document.querySelector('[data-checkout]');
    if (checkout) {
        var sumBox = document.querySelector('[data-sum]');
        var wilayaSelect = checkout.querySelector('[data-wilaya]');
        var officeCards = checkout.querySelectorAll('.office');
        var hint = checkout.querySelector('[data-offices-hint]');
        var none = checkout.querySelector('[data-offices-empty]');

        var currentMode = function () {
            var r = checkout.querySelector('[data-mode]:checked');
            var h = checkout.querySelector('input[type=hidden][name=delivery_mode]');
            return r ? r.value : (h ? h.value : 'home');
        };

        var refresh = function () {
            var mode = currentMode();
            var opt = wilayaSelect ? wilayaSelect.options[wilayaSelect.selectedIndex] : null;
            var code = opt && opt.dataset.code ? opt.dataset.code : '';

            checkout.querySelectorAll('[data-home-only]').forEach(function (el) { el.hidden = mode !== 'home'; });
            checkout.querySelectorAll('[data-office-only]').forEach(function (el) { el.hidden = mode !== 'office'; });
            checkout.querySelectorAll('[data-required-home]').forEach(function (el) { el.required = mode === 'home'; });
            checkout.querySelectorAll('.mode-card').forEach(function (card) {
                card.classList.toggle('on', card.querySelector('input').checked);
            });

            // Seuls les bureaux de la wilaya choisie sont proposés
            var shown = [];
            officeCards.forEach(function (card) {
                var ok = code !== '' && card.dataset.wilaya === code;
                card.hidden = !ok;
                if (!ok) card.querySelector('input').checked = false;
                else shown.push(card);
            });
            if (mode === 'office' && shown.length === 1) shown[0].querySelector('input').checked = true;
            officeCards.forEach(function (card) { card.classList.toggle('on', card.querySelector('input').checked); });
            if (hint) hint.hidden = code !== '';
            if (none) none.hidden = !(code !== '' && shown.length === 0);

            // Récapitulatif : livraison et total du mode / bureau choisi
            if (!sumBox) return;
            var delivery = sumBox.dataset.homeDelivery, total = sumBox.dataset.homeTotal;
            var unknown = sumBox.dataset.homeAmount === ''; // frais non communiqués sur le site
            if (mode === 'office') {
                var picked = checkout.querySelector('.office input:checked');
                if (picked) {
                    var card = picked.closest('.office');
                    delivery = card.dataset.delivery; total = card.dataset.total;
                    unknown = card.dataset.amount === '';
                } else {
                    // Bureau pas encore choisi : prix « à partir de »
                    delivery = sumBox.dataset.officeFrom || '—';
                    unknown = !sumBox.dataset.officeFrom;
                }
            }
            var d = sumBox.querySelector('[data-sum-delivery]'), t = sumBox.querySelector('[data-sum-total]');
            var note = sumBox.querySelector('[data-sum-note]');
            if (d) d.textContent = delivery;
            if (t) t.textContent = total;
            if (note) note.hidden = !unknown;
        };

        checkout.addEventListener('change', refresh);
        refresh();
    }
})();
