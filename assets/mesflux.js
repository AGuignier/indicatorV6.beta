(function () {
    const state = { flux: null, versions: [] };
    let toastTimer = null;

    function byId(id) {
        return document.getElementById(id);
    }

    function element(tag, className, text) {
        const node = document.createElement(tag);
        if (className) {
            node.className = className;
        }
        if (text !== undefined) {
            node.textContent = text;
        }
        return node;
    }

    function formatDate(value) {
        const match = String(value || '').match(/^(\d{4})-(\d{2})-(\d{2})[ T](\d{2}):(\d{2})/);
        return match ? `${match[3]}/${match[2]}/${match[1]} à ${match[4]}:${match[5]}` : String(value || '');
    }

    function showToast(message) {
        const toast = byId('fluxToast');
        toast.textContent = message;
        toast.hidden = false;
        clearTimeout(toastTimer);
        toastTimer = setTimeout(() => {
            toast.hidden = true;
        }, 4000);
    }

    async function fetchJson(url, options) {
        const response = await fetch(url, options);
        const data = await response.json().catch(() => null);
        if (!response.ok || !data || !data.success) {
            throw new Error(data?.message || `Erreur HTTP ${response.status}.`);
        }
        return data;
    }

    function openModal(modal, trigger) {
        modal.returnFocus = trigger || document.activeElement;
        modal.hidden = false;
        document.body.classList.add('flux-modal-open');
        modal.querySelector('.flux-panel').focus();
    }

    function closeModal(modal) {
        modal.hidden = true;
        const anyOpen = Boolean(document.querySelector('.flux-modal:not([hidden])'));
        document.body.classList.toggle('flux-modal-open', anyOpen);
        const target = modal.returnFocus;
        if (target && document.contains(target) && !target.closest('[hidden]')) {
            target.focus();
        }
    }

    function renderVersions() {
        const list = byId('fluxVersionsList');
        list.replaceChildren();
        if (state.versions.length === 0) {
            list.append(element('li', 'flux-empty', 'Aucune version pour ce flux.'));
            return;
        }

        state.versions.forEach(version => {
            const item = document.createElement('li');
            const row = element('div', 'flux-version-row');
            const details = element('div');
            details.append(
                element('strong', '', `Version ${version.version}`),
                element('span', '', version.nom_fichier),
                element('time', '', `${formatDate(version.date_creation)} · ${version.nombre_lignes} ligne${version.nombre_lignes > 1 ? 's' : ''} · ${version.source}`)
            );
            const view = element('button', 'flux-button secondary', 'Voir les données');
            view.type = 'button';
            view.addEventListener('click', event => openVersionData(version.id, event.currentTarget));
            row.append(details, view);
            item.append(row);
            list.append(item);
        });
    }

    async function loadVersions() {
        if (!state.flux) {
            return;
        }
        const data = await fetchJson(`get_flux_versions.php?id=${encodeURIComponent(state.flux.id)}`);
        state.flux = data.flux;
        state.versions = data.versions || [];
        byId('addVersionForm').hidden = state.flux.type !== 'manuel';
        renderVersions();
    }

    async function openVersions(button) {
        state.flux = {
            id: Number(button.dataset.fluxId),
            nom: button.dataset.fluxName,
            type: button.dataset.fluxType
        };
        state.versions = [];
        byId('versionsContext').textContent = state.flux.nom;
        byId('fluxVersionsList').replaceChildren(element('li', 'flux-empty', 'Chargement…'));
        byId('addVersionForm').hidden = true;
        openModal(byId('versionsModal'), button);
        try {
            await loadVersions();
        } catch (error) {
            byId('fluxVersionsList').replaceChildren(element('li', 'flux-alert error', error.message));
        }
    }

    function displayValue(value) {
        if (value === null || value === undefined) {
            return '';
        }
        if (typeof value === 'object') {
            return JSON.stringify(value);
        }
        return String(value);
    }

    async function openVersionData(versionId, trigger) {
        const modal = byId('dataModal');
        byId('dataContext').textContent = state.flux ? state.flux.nom : '';
        byId('dataTitle').textContent = 'Données de la version';
        byId('fluxDataHead').replaceChildren();
        byId('fluxDataBody').replaceChildren();
        byId('fluxDataNote').textContent = 'Chargement…';
        openModal(modal, trigger);
        try {
            const data = await fetchJson(`get_flux_version_data.php?id=${encodeURIComponent(versionId)}`);
            byId('dataTitle').textContent = `Version ${data.version} · ${data.nom_fichier}`;
            const headerRow = document.createElement('tr');
            data.colonnes.forEach(column => {
                headerRow.append(element('th', '', column));
            });
            byId('fluxDataHead').append(headerRow);
            data.lignes.forEach(row => {
                const tableRow = document.createElement('tr');
                data.colonnes.forEach(column => {
                    const cell = element('td', '', displayValue(row[column]));
                    cell.title = displayValue(row[column]);
                    tableRow.append(cell);
                });
                byId('fluxDataBody').append(tableRow);
            });
            byId('fluxDataNote').textContent = data.total > data.retournees
                ? `${data.retournees} lignes affichées sur ${data.total}.`
                : `${data.total} ligne${data.total > 1 ? 's' : ''}.`;
        } catch (error) {
            byId('fluxDataNote').textContent = error.message;
        }
    }

    function initialize() {
        document.querySelectorAll('[data-flux-versions]').forEach(button => {
            button.addEventListener('click', () => openVersions(button));
        });

        document.querySelectorAll('[data-flux-delete]').forEach(form => {
            form.addEventListener('submit', event => {
                if (!window.confirm(`Supprimer définitivement le flux « ${form.dataset.fluxName} » et toutes ses versions ?`)) {
                    event.preventDefault();
                }
            });
        });

        byId('addVersionForm').addEventListener('submit', async event => {
            event.preventDefault();
            if (!state.flux) {
                return;
            }
            const form = event.currentTarget;
            const submit = form.querySelector('button[type="submit"]');
            const body = new FormData(form);
            body.set('idflux', String(state.flux.id));
            submit.disabled = true;
            try {
                const result = await fetchJson('flux_versions.php', {
                    method: 'POST',
                    headers: { 'X-CSRF-Token': window.fluxCsrf || '' },
                    body
                });
                form.reset();
                await loadVersions();
                showToast(result.message);
            } catch (error) {
                showToast(error.message);
            } finally {
                submit.disabled = false;
            }
        });

        document.querySelectorAll('[data-close-flux]').forEach(button => {
            button.addEventListener('click', () => closeModal(byId(button.dataset.closeFlux)));
        });

        document.querySelectorAll('.flux-modal').forEach(modal => {
            modal.addEventListener('click', event => {
                if (event.target === modal) {
                    closeModal(modal);
                }
            });
        });

        document.addEventListener('keydown', event => {
            if (event.key !== 'Escape') {
                return;
            }
            const modals = Array.from(document.querySelectorAll('.flux-modal:not([hidden])'));
            const topModal = modals[modals.length - 1];
            if (topModal) {
                closeModal(topModal);
            }
        });
    }

    document.addEventListener('DOMContentLoaded', initialize);
})();
