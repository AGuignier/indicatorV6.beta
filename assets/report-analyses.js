(function () {
    let initialized = false;

    function init() {
        if (initialized || !window.indicatorEditor || !window.AnalysisPicker) {
            return;
        }
        initialized = true;

        const editor = window.indicatorEditor.getEditor();
        const button = document.querySelector('#insert-analysis');
        const status = document.querySelector('#status');

        function insertAnalysis(analysis) {
            const html = window.DOMPurify
                ? window.DOMPurify.sanitize(analysis.contenu_html, {
                    USE_PROFILES: { html: true },
                    FORBID_TAGS: ['style', 'form', 'input', 'button', 'textarea', 'select', 'iframe', 'object', 'embed']
                })
                : analysis.contenu_html;
            editor.chain().focus().insertContent(html).run();
            status.classList.remove('error');
            status.textContent = 'L’analyse « ' + analysis.nom + ' » a été insérée. Cliquez sur Enregistrer pour la conserver.';
        }

        button.addEventListener('click', function () {
            window.AnalysisPicker.open(insertAnalysis);
        });

        const initialId = new URLSearchParams(window.location.search).get('analyse');
        if (initialId) {
            status.textContent = 'Chargement de l’analyse à insérer…';
            window.AnalysisPicker.get(initialId).then(function (analysis) {
                insertAnalysis(analysis);
                const url = new URL(window.location.href);
                url.searchParams.delete('analyse');
                window.history.replaceState({}, '', url.pathname + (url.searchParams.toString() ? '?' + url.searchParams.toString() : ''));
            }).catch(function (error) {
                status.classList.add('error');
                status.textContent = error.message;
            });
        }
    }

    if (window.indicatorEditor && window.AnalysisPicker) {
        init();
    } else {
        window.addEventListener('indicator:ready', init, { once: true });
        window.addEventListener('load', init, { once: true });
    }
})();
