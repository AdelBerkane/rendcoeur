// Rendcoeur : page d'édition. Chaque élément est un formulaire autonome, enregistré ou supprimé seul
// par fetch() (en-tête X-CSRF-Token), puis remplacé par le HTML renvoyé par le serveur.
// Les textes viennent du bloc #edit-i18n (EditController::index()).
(function () {
    'use strict';

    var i18n = {};
    try {
        i18n = JSON.parse(document.getElementById('edit-i18n').textContent) || {};
    } catch (e) { /* bloc absent : messages vides */ }

    var root = document.querySelector('[data-edit]');
    if (!root) return;

    var csrfMeta = document.querySelector('meta[name="csrf-token"]');
    var csrf = csrfMeta ? csrfMeta.getAttribute('content') : '';
    var maxUpload = parseInt(root.getAttribute('data-max-upload'), 10) || 0;
    var maxPost = parseInt(root.getAttribute('data-max-post'), 10) || 0;
    var uidCounter = 0;

    function t(key, vars) {
        var text = i18n[key] || '';
        Object.keys(vars || {}).forEach(function (name) {
            text = text.split('{' + name + '}').join(vars[name]);
        });
        return text;
    }

    // ---------- Requêtes ----------

    // Réponse JSON + statut. Les messages du serveur priment ; sinon un message selon le statut.
    function send(url, body) {
        return fetch(url, {
            method: 'POST',
            body: body,
            credentials: 'same-origin',
            headers: { 'X-CSRF-Token': csrf, 'Accept': 'application/json' }
        }).then(function (response) {
            return response.text().then(function (text) {
                var data = null;
                try { data = JSON.parse(text); } catch (e) { /* pas du JSON : message générique */ }
                if (!data || typeof data !== 'object') data = { ok: false };
                data.status = response.status;
                if (!data.ok && !data.message) data.message = messageFor(response.status);
                return data;
            });
        }, function () {
            return { ok: false, status: 0, message: t('network') };
        });
    }

    function messageFor(status) {
        if (status === 401) return t('session');
        if (status === 403) return t('csrf');
        if (status === 413) return t('tooLarge');
        if (status === 422) return t('invalid');
        return t('technical');
    }

    // ---------- Statut et erreurs ----------

    function setStatus(form, text, kind) {
        var status = form.querySelector('[data-status]');
        if (!status) return;
        status.textContent = text || '';
        status.className = 'item__status' + (kind ? ' item__status--' + kind : '');
    }

    function sessionLink(form, data) {
        if (data.status !== 401) return;
        var status = form.querySelector('[data-status]');
        if (!status) return;
        var link = document.createElement('a');
        link.href = data.login || '/login';
        link.target = '_blank';
        link.rel = 'noopener';
        link.textContent = ' Se reconnecter (nouvel onglet)';
        status.appendChild(link);
    }

    function clearErrors(form) {
        form.querySelectorAll('.field__error').forEach(function (p) {
            p.textContent = '';
            p.hidden = true;
        });
        form.querySelectorAll('[aria-invalid]').forEach(function (el) { el.removeAttribute('aria-invalid'); });
    }

    // Erreurs indexées par nom de champ (title_fr, images[e12][alt_fr], image_file[n1]…).
    function showErrors(form, errors) {
        var first = null;
        Object.keys(errors || {}).forEach(function (name) {
            var input = null;
            form.querySelectorAll('[name]').forEach(function (el) {
                if (!input && (el.name === name || el.name === name + '[]')) input = el;
            });
            var field = input ? input.closest('.field') : null;
            var target = field ? field.querySelector('.field__error') : form.querySelector('[data-images-error]');
            if (!target) target = form.querySelector('[data-status]');
            if (target) {
                target.textContent = errors[name];
                target.hidden = false;
            }
            if (input) {
                input.setAttribute('aria-invalid', 'true');
                if (!first) first = input;
            }
        });
        if (first) first.focus();
    }

    // ---------- Modifications non enregistrées ----------

    function markDirty(form, dirty) {
        if (dirty) {
            if (!form.hasAttribute('data-dirty')) {
                form.setAttribute('data-dirty', '');
                setStatus(form, t('unsaved'), 'dirty');
            }
        } else {
            form.removeAttribute('data-dirty');
        }
    }

    function anyDirty() {
        return !!root.querySelector('form[data-item][data-dirty]');
    }

    window.addEventListener('beforeunload', function (event) {
        if (!anyDirty()) return;
        event.preventDefault();
        event.returnValue = t('confirmLeave'); // ignoré par les navigateurs récents, qui affichent leur propre texte
        return event.returnValue;
    });

    // Liens internes (déconnexion, voir le site dans le même onglet…) : confirmation explicite.
    document.addEventListener('submit', function (event) {
        var form = event.target;
        if (form.matches && form.matches('.edit-nav__logout') && anyDirty() && !window.confirm(t('confirmLeave'))) {
            event.preventDefault();
        }
    }, true);

    root.addEventListener('input', function (event) {
        var form = event.target.closest('form[data-item]');
        if (form) markDirty(form, true);
    });
    root.addEventListener('change', function (event) {
        var form = event.target.closest('form[data-item]');
        if (!form) return;
        markDirty(form, true);

        // Fichier choisi : aperçu local, et taille vérifiée tout de suite (le serveur revérifie).
        if (event.target.matches('[data-image-file]')) previewFile(event.target);
        if (event.target.matches('[data-image-remove]')) {
            var row = event.target.closest('[data-image-row]');
            if (row) row.classList.toggle('is-removed', event.target.checked);
        }
    });

    function previewFile(input) {
        var row = input.closest('[data-image-row]');
        var field = input.closest('.field');
        var error = field ? field.querySelector('.field__error') : null;
        var file = input.files && input.files[0];
        if (error) { error.hidden = true; error.textContent = ''; }
        input.removeAttribute('aria-invalid');
        if (!file || !row) return;

        if (maxUpload && file.size > maxUpload) {
            if (error) {
                error.textContent = t('fileTooLarge', { max: Math.floor(maxUpload / 1048576) + ' Mo' });
                error.hidden = false;
            }
            input.setAttribute('aria-invalid', 'true');
        }
        var preview = row.querySelector('[data-image-preview]');
        if (preview && window.URL && /^image\/(jpeg|png|webp)$/.test(file.type)) {
            var img = preview.querySelector('img') || document.createElement('img');
            img.alt = '';
            img.src = URL.createObjectURL(file);
            preview.querySelectorAll('.badge, .image-row__empty').forEach(function (el) { el.remove(); });
            preview.insertBefore(img, preview.firstChild);
        }
    }

    // ---------- Enregistrer ----------

    root.addEventListener('submit', function (event) {
        var form = event.target;
        if (!form.matches('form[data-item]')) return;
        event.preventDefault();
        if (form.hasAttribute('data-busy')) return;

        clearErrors(form);

        // Envoi plus gros que post_max_size : PHP le viderait (413 côté serveur). On prévient avant d'envoyer.
        var total = 0;
        form.querySelectorAll('input[type="file"]').forEach(function (input) {
            if (input.files && input.files[0]) total += input.files[0].size;
        });
        if (maxPost && total > maxPost * 0.95) {
            setStatus(form, t('tooLarge'), 'error');
            return;
        }

        setStatus(form, t('saving'), 'busy');
        form.setAttribute('data-busy', '');
        form.setAttribute('aria-busy', 'true');

        send(form.getAttribute('action'), new FormData(form)).then(function (data) {
            form.removeAttribute('data-busy');
            form.removeAttribute('aria-busy');
            if (!data.ok) {
                setStatus(form, data.message, 'error');
                sessionLink(form, data);
                if (data.errors) showErrors(form, data.errors);
                return;
            }
            var fresh = replaceForm(form, data.html);
            if (fresh) {
                setStatus(fresh, data.message || t('saved'), 'ok');
                var title = fresh.querySelector('.item__title');
                if (title && form.hasAttribute('data-new')) {
                    title.setAttribute('tabindex', '-1');
                    title.focus();
                }
            }
        });
    });

    function replaceForm(form, html) {
        var holder = document.createElement('div');
        holder.innerHTML = (html || '').trim();
        var fresh = holder.querySelector('form[data-item]');
        if (!fresh) return null;
        form.replaceWith(fresh);
        return fresh;
    }

    // ---------- Boutons ----------

    root.addEventListener('click', function (event) {
        var button = event.target.closest('button');
        if (!button || !root.contains(button)) return;

        if (button.hasAttribute('data-add-item')) return addItem(button.getAttribute('data-add-item'));

        var form = button.closest('form[data-item]');
        if (!form) return;

        if (button.hasAttribute('data-delete')) return deleteItem(form);
        if (button.hasAttribute('data-cancel')) return cancelNew(form);
        if (button.hasAttribute('data-move')) return moveItem(form, button.getAttribute('data-move'), button);
        if (button.hasAttribute('data-add-image')) return addImage(form);
        if (button.hasAttribute('data-image-move')) return moveImage(form, button);
        if (button.hasAttribute('data-image-cancel')) return cancelImage(form, button);
    });

    function addItem(table) {
        var template = root.querySelector('template[data-item-template="' + table + '"]');
        var list = root.querySelector('[data-items="' + table + '"]');
        if (!template || !list) return;
        var uid = 'nouveau' + (++uidCounter);
        var holder = document.createElement('div');
        holder.innerHTML = template.innerHTML.split('__uid__').join(uid);
        var form = holder.querySelector('form[data-item]');
        list.appendChild(form);
        markDirty(form, true);
        var first = form.querySelector('input:not([type=hidden]), textarea');
        if (first) first.focus();
    }

    function cancelNew(form) {
        if (form.hasAttribute('data-dirty') && !window.confirm(t('confirmCancel'))) return;
        form.remove();
    }

    function deleteItem(form) {
        if (!window.confirm(t('confirmDelete', { name: form.getAttribute('data-name') || '' }))) return;
        var body = new FormData();
        body.append('table', form.getAttribute('data-table'));
        body.append('id', form.getAttribute('data-id'));
        setStatus(form, t('deleting'), 'busy');

        send('/edit/item/delete', body).then(function (data) {
            if (!data.ok) {
                setStatus(form, data.message, 'error');
                sessionLink(form, data);
                return;
            }
            var list = form.parentNode;
            form.remove();
            announce(list, data.message || t('deleted'));
        });
    }

    // Message bref après la disparition d'un élément (zone live en tête de la liste).
    function announce(list, text) {
        if (!list) return;
        var live = list.parentNode.querySelector('[data-live]');
        if (!live) {
            live = document.createElement('p');
            live.className = 'item__status item__status--ok';
            live.setAttribute('role', 'status');
            live.setAttribute('data-live', '');
            list.parentNode.insertBefore(live, list);
        }
        live.textContent = text;
    }

    function moveItem(form, direction, button) {
        var body = new FormData();
        body.append('table', form.getAttribute('data-table'));
        body.append('id', form.getAttribute('data-id'));
        body.append('direction', direction);

        send('/edit/item/move', body).then(function (data) {
            if (!data.ok) {
                setStatus(form, data.message, 'error');
                sessionLink(form, data);
                return;
            }
            // Réordonne les formulaires enregistrés selon l'ordre renvoyé ; les nouveaux restent à la fin.
            var list = form.parentNode;
            (data.order || []).forEach(function (id) {
                var item = list.querySelector('form[data-item][data-id="' + id + '"]');
                if (item) list.appendChild(item);
            });
            list.querySelectorAll('form[data-item][data-new]').forEach(function (item) { list.appendChild(item); });
            setStatus(form, data.message || t('moved'), 'ok');
            button.focus();
        });
    }

    // ---------- Images d'un élément ----------

    function addImage(form) {
        var template = document.getElementById('image-row-template');
        var list = form.querySelector('[data-image-list]');
        if (!template || !list) return;
        var k = 'n' + (++uidCounter);
        var holder = document.createElement('ol');
        holder.innerHTML = template.innerHTML
            .split('__uid__').join(form.getAttribute('data-uid') || 'item')
            .split('__k__').join(k);
        var row = holder.querySelector('[data-image-row]');
        list.appendChild(row);
        markDirty(form, true);
        var input = row.querySelector('[data-image-file]');
        if (input) input.focus();
    }

    function cancelImage(form, button) {
        var row = button.closest('[data-image-row]');
        if (row) row.remove();
        markDirty(form, true);
    }

    // L'ordre des lignes est l'ordre envoyé (et donc l'ordre sur le site) : la première est la principale.
    function moveImage(form, button) {
        var row = button.closest('[data-image-row]');
        if (!row) return;
        if (button.getAttribute('data-image-move') === 'up' && row.previousElementSibling) {
            row.parentNode.insertBefore(row, row.previousElementSibling);
        } else if (button.getAttribute('data-image-move') === 'down' && row.nextElementSibling) {
            row.parentNode.insertBefore(row.nextElementSibling, row);
        } else {
            return;
        }
        markDirty(form, true);
        button.focus();
    }

    // ---------- Maintenance ----------

    var maintenance = root.querySelector('form[data-maintenance]');
    if (maintenance) {
        var toggle = maintenance.querySelector('input[name="on"]');
        maintenance.addEventListener('submit', function (event) { event.preventDefault(); });
        toggle.addEventListener('change', function () {
            var wanted = toggle.checked;
            var body = new FormData();
            body.append('on', wanted ? '1' : '0');
            toggle.disabled = true;
            setStatus(maintenance, t('saving'), 'busy');

            send('/edit/maintenance', body).then(function (data) {
                toggle.disabled = false;
                if (!data.ok) {
                    toggle.checked = !wanted;
                    setStatus(maintenance, data.message, 'error');
                    sessionLink(maintenance, data);
                    return;
                }
                toggle.checked = !!data.on;
                setStatus(maintenance, data.message || t(data.on ? 'maintenanceOn' : 'maintenanceOff'), 'ok');
            });
        });
    }
})();
