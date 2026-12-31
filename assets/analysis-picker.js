(function () {
    let modal = null;
    let list = null;
    let status = null;
    let onSelect = null;

    function close() {
        if (modal) {
            modal.hidden = true;
        }
        onSelect = null;
    }

    function ensureModal() {
        if (modal) {
            return;
        }
        modal = document.createElement('div');
        modal.className = 'analysis-picker-modal';
        modal.hidden = true;
        modal.innerHTML = '<section class="analysis-picker-panel" role="dialog" aria-modal="true" aria-labelledby="analysis-picker-title">'
            + '<div class="analysis-picker-header"><h2 id="analysis-picker-title">Insérer une analyse</h2>'
            + '<button type="button" class="analysis-picker-close" aria-label="Fermer">×</button></div>'
            + '<p class="analysis-picker-status" role="status" aria-live="polite"></p>'
            + '<ul class="analysis-picker-list"></ul></section>';
        document.body.appendChild(modal);
        list = modal.querySelector('.analysis-picker-list');
        status = modal.querySelector('.analysis-picker-status');
        modal.querySelector('.analysis-picker-close').addEventListener('click', close);
        modal.addEventListener('click', function (event) {
            if (event.target === modal) {
                close();
            }
        });
        document.addEventListener('keydown', function (event) {
            if (event.key === 'Escape' && !modal.hidden) {
                close();
            }
        });
    }

    async function fetchJson(url) {
        const response = await fetch(url, { headers: { 'Accept': 'application/json' } });
        const result = await response.json().catch(function () { return null; });
        if (!response.ok || !result || !result.success) {
            throw new Error(result && result.message ? result.message : 'Erreur HTTP ' + response.status + '.');
        }
        return result;
    }

    async function get(id) {
        const result = await fetchJson('get_analyse.php?id=' + encodeURIComponent(id));
        return result.analyse;
    }

    async function open(callback) {
        ensureModal();
        onSelect = callback;
        modal.hidden = false;
        list.replaceChildren();
        status.classList.remove('error');
        status.textContent = 'Chargement des analyses…';
        try {
            const result = await fetchJson('get_analyses.php');
            const analyses = result.analyses || [];
            status.textContent = analyses.length === 0 ? 'Aucune analyse disponible.' : '';
            analyses.forEach(function (analysis) {
                const item = document.createElement('li');
                const button = document.createElement('button');
                const title = document.createElement('strong');
                const question = document.createElement('span');
                button.type = 'button';
                button.className = 'analysis-picker-item';
                title.textContent = analysis.nom;
                question.textContent = analysis.question;
                button.append(title, question);
                button.addEventListener('click', async function () {
                    button.disabled = true;
                    status.textContent = 'Chargement de l’analyse…';
                    try {
                        const selected = await get(analysis.id);
                        const callback = onSelect;
                        close();
                        if (callback) {
                            callback(selected);
                        }
                    } catch (error) {
                        status.textContent = error.message;
                        status.classList.add('error');
                        button.disabled = false;
                    }
                });
                item.appendChild(button);
                list.appendChild(item);
            });
        } catch (error) {
            status.textContent = error.message;
            status.classList.add('error');
        }
    }

    window.AnalysisPicker = { open: open, get: get, close: close };
})();
