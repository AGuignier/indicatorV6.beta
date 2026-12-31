(function () {
    let initialized = false;

    function safeImageUrl(value) {
        const url = String(value || '').trim();

        if (!url || /[\u0000-\u001f\u007f]/.test(url)) {
            return '';
        }

        if (/^data:/i.test(url)) {
            return /^data:image\/(?:png|jpe?g|gif|webp);base64,[a-z0-9+/=\s]+$/i.test(url) ? url : '';
        }

        if (/^[a-z][a-z0-9+.-]*:/i.test(url) && !/^https?:\/\//i.test(url)) {
            return '';
        }

        return url;
    }

    function init() {
        if (initialized || !window.indicatorEditor) {
            return;
        }

        initialized = true;

        const editor = window.indicatorEditor.getEditor();
        const view = editor.view;
        const editorElement = document.querySelector('#editor');
        const shell = document.querySelector('.report-editor-shell');
        const contextButton = document.querySelector('#graph-context-add');
        const modal = document.querySelector('#report-graph-modal');
        const closeButton = document.querySelector('#report-graph-modal-close');
        const cancelButton = document.querySelector('#report-graph-cancel');
        const insertButton = document.querySelector('#report-graph-insert');
        const list = document.querySelector('#report-graph-list');
        const analysisList = document.querySelector('#report-analysis-list');
        const graphListStatus = document.querySelector('#report-graph-list-status');
        const analysisListStatus = document.querySelector('#report-analysis-list-status');
        const modalStatus = document.querySelector('#report-graph-modal-status');
        const status = document.querySelector('#status');
        let insertionPos = null;
        let selectedGraph = null;
        let selectedAnalysis = null;
        let requestRevision = 0;
        let insertionRevision = 0;

        function hideContext() {
            contextButton.hidden = true;
        }

        function setElementStatus(element, message, isError = false) {
            element.textContent = message;
            element.classList.toggle('error', isError);
        }

        function setModalStatus(message, isError = false) {
            setElementStatus(modalStatus, message, isError);
        }

        function clearSelection() {
            insertionRevision += 1;
            selectedGraph = null;
            selectedAnalysis = null;
            modal.querySelectorAll('.report-graph-item').forEach(element => {
                element.classList.remove('is-selected');
                element.setAttribute('aria-pressed', 'false');
            });
            insertButton.disabled = true;
        }

        function closeModal() {
            if (modal.hidden) {
                return;
            }

            requestRevision += 1;
            modal.hidden = true;
            document.body.classList.remove('report-graph-modal-open');
            insertionPos = null;
            clearSelection();
            setModalStatus('');
            hideContext();
            view.focus();
        }

        function selectGraph(graph, item) {
            clearSelection();
            selectedGraph = graph;
            item.classList.add('is-selected');
            item.setAttribute('aria-pressed', 'true');
            insertButton.disabled = !selectedGraph.lien_imagegraph;
            setModalStatus(selectedGraph.lien_imagegraph ? '' : 'Image indisponible pour ce graphique.', !selectedGraph.lien_imagegraph);
        }

        function selectAnalysis(analysis, item) {
            clearSelection();
            selectedAnalysis = analysis;
            item.classList.add('is-selected');
            item.setAttribute('aria-pressed', 'true');
            insertButton.disabled = false;
            setModalStatus('');
        }

        function renderGraphs(graphs) {
            list.replaceChildren();

            graphs.forEach(graph => {
                const id = Number(graph.id);
                if (!Number.isInteger(id) || id <= 0) {
                    return;
                }

                const normalized = {
                    id,
                    titre: String(graph.titre || 'Graphe ' + id),
                    description: String(graph.description || ''),
                    lien_imagegraph: safeImageUrl(graph.lien_imagegraph)
                };
                const item = document.createElement('button');
                const text = document.createElement('span');
                const title = document.createElement('strong');
                const description = document.createElement('span');
                const visual = document.createElement('span');
                const image = document.createElement('img');

                item.type = 'button';
                item.className = 'report-graph-item';
                item.dataset.graphId = String(id);
                item.setAttribute('aria-pressed', 'false');
                text.className = 'report-graph-item-text';
                title.className = 'report-graph-item-title';
                title.textContent = normalized.titre;
                description.className = 'report-graph-item-description';
                description.textContent = normalized.description || 'Aucune description';
                visual.className = 'report-graph-item-visual';
                image.className = 'report-graph-item-image';
                image.alt = normalized.titre;
                image.loading = 'lazy';

                if (normalized.lien_imagegraph) {
                    image.src = normalized.lien_imagegraph;
                    visual.append(image);
                } else {
                    visual.textContent = 'Image indisponible';
                }

                text.append(title, description);
                item.append(text, visual);
                item.addEventListener('click', () => selectGraph(normalized, item));
                list.append(item);
            });

            return list.children.length;
        }

        function renderAnalyses(analyses) {
            analysisList.replaceChildren();

            analyses.forEach(analysis => {
                const id = Number(analysis.id);
                if (!Number.isInteger(id) || id <= 0) {
                    return;
                }

                const normalized = {
                    id,
                    nom: String(analysis.nom || 'Analyse ' + id),
                    question: String(analysis.question || '')
                };
                const item = document.createElement('button');
                const text = document.createElement('span');
                const title = document.createElement('strong');
                const description = document.createElement('span');

                item.type = 'button';
                item.className = 'report-graph-item report-analysis-item';
                item.dataset.analysisId = String(id);
                item.setAttribute('aria-pressed', 'false');
                text.className = 'report-graph-item-text';
                title.className = 'report-graph-item-title';
                title.textContent = normalized.nom;
                description.className = 'report-graph-item-description';
                description.textContent = normalized.question || 'Aucune description';
                text.append(title, description);
                item.append(text);
                item.addEventListener('click', () => selectAnalysis(normalized, item));
                analysisList.append(item);
            });

            return analysisList.children.length;
        }

        async function fetchJson(url, errorMessage) {
            const response = await fetch(url, {
                headers: { 'Accept': 'application/json' }
            });
            const result = await response.json().catch(() => null);

            if (!response.ok || !result || result.success === false) {
                throw new Error(result?.message || errorMessage);
            }

            return result;
        }

        async function loadGraphs(revision) {
            setElementStatus(graphListStatus, 'Chargement des graphiques…');

            try {
                const result = await fetchJson('rapport_graphes.php', 'Impossible de charger les graphiques.');
                if (revision !== requestRevision) {
                    return;
                }

                const graphs = Array.isArray(result.graphes) ? result.graphes : [];
                const count = renderGraphs(graphs);
                setElementStatus(graphListStatus, count === 0 ? 'Aucun graphique disponible.' : '');
            } catch (error) {
                if (revision === requestRevision) {
                    list.replaceChildren();
                    setElementStatus(graphListStatus, error.message || 'Impossible de charger les graphiques.', true);
                }
            }
        }

        async function loadAnalyses(revision) {
            setElementStatus(analysisListStatus, 'Chargement des analyses…');

            try {
                const result = await fetchJson('get_analyses.php', 'Impossible de charger les analyses.');
                if (revision !== requestRevision) {
                    return;
                }

                const analyses = Array.isArray(result.analyses) ? result.analyses : [];
                const count = renderAnalyses(analyses);
                setElementStatus(analysisListStatus, count === 0 ? 'Aucune analyse disponible.' : '');
            } catch (error) {
                if (revision === requestRevision) {
                    analysisList.replaceChildren();
                    setElementStatus(analysisListStatus, error.message || 'Impossible de charger les analyses.', true);
                }
            }
        }

        function openModal() {
            if (insertionPos === null) {
                return;
            }

            clearSelection();
            list.replaceChildren();
            analysisList.replaceChildren();
            setModalStatus('');
            setElementStatus(graphListStatus, '');
            setElementStatus(analysisListStatus, '');
            modal.hidden = false;
            document.body.classList.add('report-graph-modal-open');
            hideContext();
            closeButton.focus();
            const revision = ++requestRevision;
            loadGraphs(revision);
            loadAnalyses(revision);
        }

        function showContext(event) {
            if (!modal.hidden || event.button !== 0) {
                return;
            }

            const coordinates = view.posAtCoords({ left: event.clientX, top: event.clientY });
            if (!coordinates) {
                hideContext();
                return;
            }

            const domPosition = view.domAtPos(coordinates.pos);
            const node = domPosition.node;
            const element = node.nodeType === 1 ? node : node.parentElement;
            const block = element?.closest('p, h1, h2, h3, h4, li, blockquote, pre, td, th, figure, article, .report-analysis-marker');

            if (!block || !view.dom.contains(block)) {
                hideContext();
                return;
            }

            insertionPos = coordinates.pos;

            const shellRect = shell.getBoundingClientRect();
            const page = block.closest('section.docx') || editorElement;
            const pageRect = page.getBoundingClientRect();
            const blockRect = block.getBoundingClientRect();
            const left = Math.max(4, pageRect.left - shellRect.left - 42);
            const top = Math.max(4, blockRect.top - shellRect.top);

            contextButton.style.left = left + 'px';
            contextButton.style.top = top + 'px';
            contextButton.hidden = false;
        }

        function insertSelectedGraph() {
            if (!selectedGraph || !selectedGraph.lien_imagegraph || insertionPos === null) {
                return;
            }

            const graph = selectedGraph;
            const position = insertionPos;
            editor.chain()
                .focus()
                .insertContentAt(position, {
                    type: 'reportGraph',
                    attrs: {
                        graphId: String(graph.id),
                        name: graph.titre,
                        src: graph.lien_imagegraph,
                        alt: graph.titre
                    }
                })
                .run();

            insertionPos = null;
            closeModal();
            status.classList.remove('error');
            status.textContent = 'Le graphe « ' + graph.titre + ' » a été ajouté au rapport en image.';
        }

        function analysisMarker(id, position) {
            const label = position === 'debut' ? 'Début' : 'Fin';
            return '<div class="report-analysis-marker" data-report-analysis-marker="' + position + '" data-analyse-id="' + id + '">'
                + '<span data-editor-only="true">' + label + ' analyse #' + id + '</span></div>';
        }

        function sanitizeAnalysisHtml(html) {
            if (!window.DOMPurify) {
                throw new Error('Le module de nettoyage HTML n’a pas pu être chargé.');
            }

            return window.DOMPurify.sanitize(String(html || ''), {
                USE_PROFILES: { html: true },
                FORBID_TAGS: ['style', 'form', 'input', 'button', 'textarea', 'select', 'iframe', 'object', 'embed'],
                ALLOW_DATA_ATTR: true
            });
        }

        async function insertSelectedAnalysis() {
            if (!selectedAnalysis || insertionPos === null) {
                return;
            }

            const analysis = selectedAnalysis;
            const position = insertionPos;
            const revision = ++insertionRevision;
            insertButton.disabled = true;
            setModalStatus('Chargement de l’analyse…');

            try {
                const result = await fetchJson('get_analyse.php?id=' + encodeURIComponent(analysis.id), 'Impossible de charger l’analyse.');
                if (revision !== insertionRevision || modal.hidden || insertionPos !== position) {
                    return;
                }

                const id = Number(result.analyse?.id);
                if (!Number.isInteger(id) || id <= 0) {
                    throw new Error('Identifiant de l’analyse invalide.');
                }
                const html = sanitizeAnalysisHtml(result.analyse.contenu_html);
                if (!html.trim()) {
                    throw new Error('Cette analyse ne contient aucun HTML exploitable.');
                }

                const content = analysisMarker(id, 'debut') + html + analysisMarker(id, 'fin');
                editor.chain().focus().insertContentAt(position, content).run();
                insertionPos = null;
                closeModal();
                status.classList.remove('error');
                status.textContent = 'L’analyse « ' + analysis.nom + ' » a été ajoutée au rapport en HTML.';
            } catch (error) {
                if (revision !== insertionRevision) {
                    return;
                }
                setModalStatus(error.message || 'Impossible d’insérer l’analyse.', true);
                insertButton.disabled = false;
            }
        }

        function insertSelected() {
            if (selectedGraph) {
                insertSelectedGraph();
            } else if (selectedAnalysis) {
                insertSelectedAnalysis();
            }
        }

        view.dom.addEventListener('click', showContext);
        contextButton.addEventListener('click', openModal);
        closeButton.addEventListener('click', closeModal);
        cancelButton.addEventListener('click', closeModal);
        insertButton.addEventListener('click', insertSelected);
        editorElement.addEventListener('scroll', hideContext);
        window.addEventListener('resize', hideContext);
        modal.addEventListener('click', event => {
            if (event.target === modal) {
                closeModal();
            }
        });
        document.addEventListener('click', event => {
            if (!editorElement.contains(event.target) && !contextButton.contains(event.target)) {
                hideContext();
            }
        });
        document.addEventListener('keydown', event => {
            if (event.key === 'Escape') {
                closeModal();
                hideContext();
            }
        });
    }

    if (window.indicatorEditor) {
        init();
    } else {
        window.addEventListener('indicator:ready', init, { once: true });
    }
})();
