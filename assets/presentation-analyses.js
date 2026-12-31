(function () {
    const token = document.querySelector('meta[name="analyse-csrf"]')?.content || '';
    let status = null;

    function presentationId() {
        const fromEditor = parseInt(window.currentPresentationId || '', 10);
        if (fromEditor > 0) {
            return fromEditor;
        }
        return parseInt(new URLSearchParams(window.location.search).get('id') || '', 10) || 0;
    }

    function setPresentationId(id) {
        window.currentPresentationId = id;
        const url = new URL(window.location.href);
        url.searchParams.set('id', String(id));
        url.searchParams.delete('analyse');
        window.history.replaceState({}, '', url);
    }

    function showStatus(message, isError) {
        const section = document.getElementById('presentation-analyses');
        if (!section) {
            return;
        }
        section.hidden = false;
        if (!status) {
            status = document.createElement('p');
            status.className = 'analysis-form-help';
            status.setAttribute('role', 'status');
            section.appendChild(status);
        }
        status.textContent = message || '';
        status.classList.toggle('error', Boolean(isError));
    }

    async function fetchJson(url, options) {
        const response = await fetch(url, options);
        const result = await response.json().catch(function () { return null; });
        if (!response.ok || !result || result.success === false) {
            throw new Error(result && result.message ? result.message : 'Erreur HTTP ' + response.status + '.');
        }
        return result;
    }

    function renderSlides(slides) {
        const section = document.getElementById('presentation-analyses');
        const list = document.getElementById('presentation-analyses-list');
        if (!section || !list) {
            return;
        }
        list.replaceChildren();
        section.hidden = slides.length === 0;
        slides.forEach(function (slide) {
            const card = document.createElement('article');
            card.className = 'analysis-presentation-slide';
            const header = document.createElement('div');
            header.className = 'analyses-header';
            const title = document.createElement('h3');
            title.textContent = slide.titre;
            const remove = document.createElement('button');
            remove.type = 'button';
            remove.className = 'analyses-button danger';
            remove.textContent = 'Supprimer';
            remove.addEventListener('click', function () {
                deleteSlide(slide.id);
            });
            header.append(title, remove);
            const content = document.createElement('div');
            content.className = 'analysis-content';
            if (window.DOMPurify) {
                content.innerHTML = window.DOMPurify.sanitize(slide.contenu_html);
            } else {
                content.textContent = slide.contenu_texte;
            }
            card.append(header, content);
            list.appendChild(card);
        });
    }

    async function loadSlides() {
        const id = presentationId();
        const section = document.getElementById('presentation-analyses');
        if (!id) {
            if (section) {
                section.hidden = true;
            }
            return;
        }
        try {
            const result = await fetchJson('get_presentation_analyses.php?id=' + encodeURIComponent(id), {
                headers: { 'Accept': 'application/json' }
            });
            renderSlides(result.slides || []);
        } catch (error) {
            if (section) {
                section.hidden = false;
            }
            showStatus(error.message, true);
        }
    }

    function removeEmptyGraphSlides() {
        document.querySelectorAll('.slide-card').forEach(function (card) {
            const graphId = window.presentationGraphs?.[card.dataset.slideId];
            const image = card.querySelector('.slide-image');
            if (!graphId && !image?.getAttribute('src')) {
                card.remove();
            }
        });
    }

    async function insertAnalysis(analysisId) {
        const id = presentationId();
        const creatingPresentation = id === 0;
        const name = document.getElementById('presentation-name')?.value.trim() || '';
        const body = new URLSearchParams();
        body.append('csrf_token', token);
        body.append('id_analyse', String(analysisId));
        body.append('id_presentation', id ? String(id) : '');
        body.append('nom_presentation', name);
        body.append('partie', '1');
        showStatus('Insertion de l’analyse…', false);
        const result = await fetchJson('inserer_analyse_presentation.php', {
            method: 'POST',
            headers: {
                'Accept': 'application/json',
                'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
            },
            body: body
        });
        setPresentationId(result.presentation_id);
        const nameInput = document.getElementById('presentation-name');
        if (nameInput && !nameInput.value.trim() && result.presentation_name) {
            nameInput.value = result.presentation_name;
        }
        if (creatingPresentation) {
            removeEmptyGraphSlides();
        }
        await loadSlides();
        showStatus('Analyse insérée. Cliquez sur Enregistrer pour conserver les autres modifications.', false);
    }

    async function deleteSlide(slideId) {
        if (!window.confirm('Voulez-vous vraiment supprimer ce slide d’analyse ?')) {
            return;
        }
        const body = new URLSearchParams();
        body.append('csrf_token', token);
        body.append('id_presentation', String(presentationId()));
        body.append('id_slide', String(slideId));
        try {
            await fetchJson('supprimer_analyse_presentation.php', {
                method: 'POST',
                headers: {
                    'Accept': 'application/json',
                    'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8'
                },
                body: body
            });
            await loadSlides();
        } catch (error) {
            showStatus(error.message, true);
        }
    }

    document.addEventListener('DOMContentLoaded', function () {
        const button = document.getElementById('insert-analysis-presentation');
        if (button) {
            button.addEventListener('click', function () {
                if (!window.AnalysisPicker) {
                    showStatus('Le sélecteur d’analyses n’a pas pu être chargé.', true);
                    return;
                }
                window.AnalysisPicker.open(function (analysis) {
                    insertAnalysis(analysis.id).catch(function (error) {
                        showStatus(error.message, true);
                    });
                });
            });
        }
        loadSlides();
        const currentUrl = new URL(window.location.href);
        if (currentUrl.searchParams.get('nouvelle_presentation') === '1') {
            removeEmptyGraphSlides();
            currentUrl.searchParams.delete('nouvelle_presentation');
            window.history.replaceState({}, '', currentUrl);
        }
        const analysisId = parseInt(new URLSearchParams(window.location.search).get('analyse') || '', 10);
        if (analysisId > 0) {
            insertAnalysis(analysisId).catch(function (error) {
                showStatus(error.message, true);
            });
        }
    });
})();
