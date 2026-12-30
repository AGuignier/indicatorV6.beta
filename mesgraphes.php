<?php
ob_start();
include 'menu.php';
$menuHtml = ob_get_clean();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indicator - Mes graphes Versions</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <style>
        .header-actions {
            display: flex;
            gap: 8px;
        }

        .crumbs {
            padding: 10px 0;
            font-size: 14px;
        }

        .crumb-link {
            padding: 0;
            border: 0;
            background: transparent;
            color: #2563eb;
            font: inherit;
            cursor: pointer;
        }

        #cardsGrid {
            margin-top: 20px;
        }

        .graph-card-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 12px;
        }

        .graph-card-title {
            min-width: 0;
        }

        .graph-card-header .graph-version-active {
            margin: 6px 0 0;
            color: var(--primary);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .count-badge {
            flex: 0 0 auto;
            padding: 5px 8px;
            border-radius: 999px;
            background: #eef1ff;
            color: var(--primary);
            font-size: 0.72rem;
            font-weight: 700;
            white-space: nowrap;
        }

        .graph-card-image img {
            max-width: 100%;
            max-height: 170px;
            object-fit: contain;
            cursor: pointer;
        }

        .graph-card-image i {
            cursor: pointer;
        }

        .graph-card-footer {
            display: grid;
            grid-template-columns: repeat(3, minmax(0, 1fr));
            gap: 8px;
        }

        .graph-card-footer .btn {
            padding: 8px 6px;
        }

        .version-modal-open {
            overflow: hidden;
        }

        .version-modal {
            position: fixed;
            inset: 0;
            z-index: 1000;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 20px;
            background: rgba(33, 37, 41, 0.46);
        }

        .version-modal[hidden],
        .version-toast[hidden] {
            display: none !important;
        }

        .version-panel {
            width: min(100%, 460px);
            max-height: calc(100vh - 40px);
            overflow: auto;
            padding: 20px;
            border-radius: 12px;
            background: #ffffff;
            box-shadow: 0 18px 50px rgba(33, 37, 41, 0.24);
        }

        .version-panel:focus {
            outline: none;
        }

        .version-panel-header {
            display: flex;
            align-items: flex-start;
            justify-content: space-between;
            gap: 16px;
            margin-bottom: 8px;
        }

        .version-panel-header h2 {
            margin: 0;
            font-size: 1.2rem;
        }

        .version-eyebrow {
            margin: 0 0 5px;
            color: var(--primary);
            font-size: 0.72rem;
            font-weight: 700;
            letter-spacing: 0.04em;
            text-transform: uppercase;
        }

        .version-close {
            width: 32px;
            height: 32px;
            flex: 0 0 auto;
            border: 0;
            border-radius: 50%;
            background: var(--light);
            color: var(--gray);
            font-size: 1.35rem;
            cursor: pointer;
        }

        .version-intro {
            margin: 0;
            color: var(--gray);
            font-size: 0.82rem;
            line-height: 1.45;
        }

        .versions-list {
            display: grid;
            gap: 8px;
            margin: 16px 0;
            padding: 0;
            list-style: none;
        }

        .version-row {
            display: flex;
            flex-wrap: wrap;
            align-items: center;
            justify-content: space-between;
            gap: 10px;
            padding: 11px 12px;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            background: #ffffff;
        }

        .version-row.selected {
            border-color: var(--primary);
            background: #eef1ff;
        }

        .version-select {
            min-width: 0;
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: space-between;
            gap: 8px;
            padding: 0;
            border: 0;
            background: transparent;
            color: var(--dark);
            text-align: left;
            cursor: pointer;
        }

        .version-select strong,
        .version-select time {
            display: block;
        }

        .version-select strong {
            font-size: 0.9rem;
        }

        .version-select time,
        .version-state {
            margin-top: 3px;
            color: var(--gray);
            font-size: 0.76rem;
        }

        .version-state {
            color: var(--primary);
            font-weight: 700;
        }

        .version-execute,
        .version-edit {
            min-height: 30px;
            flex: 0 0 auto;
            padding: 5px 8px;
            border: 1px solid var(--primary);
            border-radius: 5px;
            background: var(--primary);
            color: #ffffff;
            font-size: 0.72rem;
            font-weight: 700;
            cursor: pointer;
        }

        .version-edit {
            background: #ffffff;
            color: var(--primary);
        }

        .version-edit:hover {
            background: #eef1ff;
        }

        .version-add {
            width: 100%;
            display: flex;
            align-items: center;
            justify-content: center;
            gap: 9px;
            padding: 10px;
            border: 1px dashed var(--primary);
            border-radius: 8px;
            background: #f8faff;
            color: var(--primary);
            font-weight: 700;
            cursor: pointer;
        }

        .version-add:disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }

        .version-plus {
            width: 24px;
            height: 24px;
            display: inline-grid;
            place-items: center;
            border-radius: 50%;
            background: var(--primary);
            color: #ffffff;
            font-size: 1.15rem;
        }

        .version-form {
            margin-top: 16px;
        }

        .version-form label:not(.version-file-button) {
            display: block;
            margin-bottom: 7px;
            font-size: 0.86rem;
            font-weight: 700;
        }

        .version-form textarea {
            width: 100%;
            min-height: 150px;
            resize: vertical;
            padding: 10px;
            border: 1px solid #cbd5e1;
            border-radius: 7px;
            font: inherit;
            font-size: 0.84rem;
        }

        .version-file-row {
            display: flex;
            align-items: center;
            flex-wrap: wrap;
            gap: 9px;
            margin-top: 9px;
        }

        .version-file-button {
            display: inline-flex;
            align-items: center;
            min-height: 34px;
            padding: 7px 11px;
            border: 1px solid #27ae60;
            border-radius: 6px;
            color: #218653;
            font-size: 0.8rem;
            font-weight: 700;
            cursor: pointer;
        }

        .version-file-status {
            color: var(--gray);
            font-size: 0.76rem;
        }

        .version-input-file {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            white-space: nowrap;
            border: 0;
        }

        .version-error {
            min-height: 18px;
            margin: 7px 0 0;
            color: #c0392b;
            font-size: 0.78rem;
        }

        .version-actions {
            display: flex;
            justify-content: flex-end;
            gap: 8px;
            margin-top: 14px;
        }

        .version-toast {
            position: fixed;
            left: 50%;
            bottom: 20px;
            z-index: 2000;
            transform: translateX(-50%);
            max-width: calc(100% - 32px);
            padding: 10px 15px;
            border-radius: 6px;
            background: var(--dark);
            color: #ffffff;
            box-shadow: 0 5px 18px rgba(33, 37, 41, 0.22);
            font-size: 0.82rem;
            text-align: center;
        }

        @media (max-width: 768px) {
            .header-actions {
                flex-direction: column;
            }

            .version-state {
                display: none;
            }
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <?php echo $menuHtml; ?>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Mes graphes</h1>
            <div class="header-actions">
                <button class="btn" id="createGraphBtn" type="button">
                    <i class="fas fa-plus"></i> Ajouter un graphe
                </button>
                <button class="btn" id="newFolderButton" type="button">
                    <i class="fas fa-folder-plus"></i> Nouveau dossier
                </button>
            </div>
        </div>

        <div class="crumbs" id="crumbs"></div>
        <div class="graphs-grid" id="cardsGrid"></div>
    </div>

    <div class="version-modal" id="versionsModal" hidden>
        <section class="version-panel" role="dialog" aria-modal="true" aria-labelledby="versionsTitle" tabindex="-1">
            <header class="version-panel-header">
                <div>
                    <p class="version-eyebrow" id="versionsContext"></p>
                    <h2 id="versionsTitle">Versions</h2>
                </div>
                <button class="version-close" type="button" data-close="versionsModal" aria-label="Fermer">×</button>
            </header>
            <p class="version-intro" id="versionsHint"></p>
            <ul class="versions-list" id="versionsList"></ul>
            <button class="version-add" id="addVersionButton" type="button">
                <span class="version-plus" aria-hidden="true">+</span>
                Ajouter une version
            </button>
        </section>
    </div>

    <div class="version-modal" id="addVersionModal" hidden>
        <section class="version-panel" role="dialog" aria-modal="true" aria-labelledby="addVersionTitle" tabindex="-1">
            <header class="version-panel-header">
                <div>
                    <p class="version-eyebrow" id="newVersionLabel"></p>
                    <h2 id="addVersionTitle">Ajouter une version</h2>
                </div>
                <button class="version-close" type="button" data-close="addVersionModal" aria-label="Fermer">×</button>
            </header>
            <p class="version-intro" id="addVersionIntro">La requête du graphe origine sera réutilisée avec ce nouveau jeu de données.</p>
            <form class="version-form" id="addVersionForm">
                <label for="versionData">Données</label>
                <textarea id="versionData" placeholder="Collez ici le jeu de données…" required></textarea>
                <div class="version-file-row">
                    <label class="version-file-button" for="versionFile">Charger fichier</label>
                    <input class="version-input-file" id="versionFile" type="file" accept=".txt,.csv,.tsv,.tab,.json,.md">
                    <span class="version-file-status" id="fileStatus" aria-live="polite"></span>
                </div>
                <p class="version-error" id="versionError" role="alert"></p>
                <div class="version-actions">
                    <button class="btn btn-outline" type="button" data-close="addVersionModal">Annuler</button>
                    <button class="btn" id="saveVersionButton" type="submit">Enregistrer</button>
                </div>
            </form>
        </section>
    </div>

    <div class="version-toast" id="toast" role="status" aria-live="polite" hidden></div>

    <script>
        const state = {
            folder: null,
            folders: [],
            graphs: [],
            active: {},
            selectedRoot: null,
            editingId: null
        };

        const versionsModal = document.getElementById('versionsModal');
        const addVersionModal = document.getElementById('addVersionModal');
        const versionsList = document.getElementById('versionsList');
        const addVersionForm = document.getElementById('addVersionForm');
        const versionData = document.getElementById('versionData');
        const versionFile = document.getElementById('versionFile');
        const versionError = document.getElementById('versionError');
        const fileStatus = document.getElementById('fileStatus');
        const saveVersionButton = document.getElementById('saveVersionButton');
        let toastTimer = null;

        function byId(id) {
            return document.getElementById(id);
        }

        function makeElement(tag, className, text) {
            const element = document.createElement(tag);
            if (className) {
                element.className = className;
            }
            if (text !== undefined) {
                element.textContent = text;
            }
            return element;
        }

        function formatDate(value) {
            if (!value) {
                return '';
            }
            const match = String(value).match(/^(\d{4})-(\d{2})-(\d{2})/);
            return match ? `${match[3]}/${match[2]}/${match[1]}` : String(value);
        }

        function graphUrl(path) {
            if (!path) {
                return '';
            }
            let url = String(path).replace(/\\/g, '/');
            const index = url.indexOf('htdocs/');
            if (index !== -1) {
                url = '/' + url.substring(index + 7);
            }
            return /^\s*(?:javascript|data|vbscript):/i.test(url) ? '' : url;
        }

        async function fetchJson(url, options) {
            const response = await fetch(url, options);
            const text = await response.text();
            let data;
            try {
                data = JSON.parse(text);
            } catch {
                const message = text.replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
                throw new Error(message ? message.slice(0, 500) : `Réponse serveur invalide (HTTP ${response.status}).`);
            }
            if (!response.ok) {
                throw new Error(data.error || `Erreur HTTP ${response.status}.`);
            }
            return data;
        }

        function selectedGraph() {
            return state.graphs.find(graph => graph.idgraphe_origine === state.selectedRoot);
        }

        function activeVersion(graph) {
            const activeId = state.active[graph.idgraphe_origine];
            return graph.versions.find(version => version.id === activeId) || graph.versions[graph.versions.length - 1];
        }

        function showToast(message) {
            const toast = byId('toast');
            toast.textContent = message;
            toast.hidden = false;
            clearTimeout(toastTimer);
            toastTimer = setTimeout(() => {
                toast.hidden = true;
            }, 3000);
        }

        function openModal(modal, trigger) {
            modal.returnFocus = trigger || document.activeElement;
            modal.hidden = false;
            document.body.classList.add('version-modal-open');
            modal.querySelector('.version-panel').focus();
        }

        function closeModal(modal) {
            modal.hidden = true;
            if (modal === addVersionModal) {
                state.editingId = null;
            }
            const anyOpen = Boolean(document.querySelector('.version-modal:not([hidden])'));
            document.body.classList.toggle('version-modal-open', anyOpen);
            const target = modal.returnFocus;
            if (target && document.contains(target) && !target.closest('[hidden]')) {
                target.focus();
            }
        }

        function executeVersion(graph, version) {
            const url = graphUrl(version.lien_execution);
            if (!url) {
                showToast('Aucun fichier HTML n’est associé à cette version.');
                return;
            }
            state.active[graph.idgraphe_origine] = version.id;
            renderCards();
            if (!versionsModal.hidden) {
                closeModal(versionsModal);
            }
            window.open(url, '_self');
        }

        function renderCrumbs(path) {
            const crumbs = byId('crumbs');
            crumbs.replaceChildren();
            const root = makeElement('button', 'crumb-link', '📁 Mon espace');
            root.type = 'button';
            root.addEventListener('click', () => loadGraphs(null));
            crumbs.append(root);

            path.forEach((folder, index) => {
                crumbs.append(makeElement('span', '', ' › '));
                if (index === path.length - 1) {
                    const current = makeElement('span', '', `📁 ${folder.nom}`);
                    current.style.fontWeight = '600';
                    crumbs.append(current);
                } else {
                    const link = makeElement('button', 'crumb-link', `📁 ${folder.nom}`);
                    link.type = 'button';
                    link.addEventListener('click', () => loadGraphs(folder.id));
                    crumbs.append(link);
                }
            });
        }

        function renderFolders(folders, grid) {
            folders.forEach(folder => {
                const card = makeElement('article', 'graph-card');
                card.style.cursor = 'pointer';
                const header = makeElement('div', 'graph-card-header');
                header.append(
                    makeElement('h3', '', `📁 ${folder.nom}`),
                    makeElement('p', '', `${folder.nb_elements} élément(s)`)
                );
                const image = makeElement('div', 'graph-card-image');
                image.append(makeElement('i', 'fas fa-folder fa-3x'));
                image.style.color = '#f59e0b';
                const footer = makeElement('div', 'graph-card-footer');
                const open = makeElement('button', 'btn', 'Ouvrir');
                open.type = 'button';
                open.addEventListener('click', event => {
                    event.stopPropagation();
                    loadGraphs(folder.id);
                });
                footer.append(open);
                card.append(header, image, footer);
                card.addEventListener('click', () => loadGraphs(folder.id));
                grid.append(card);
            });
        }

        function renderGraphs(grid) {
            if (state.graphs.length === 0 && state.folders.length === 0) {
                grid.append(makeElement('p', '', 'Aucun graphe dans cet espace.'));
                return;
            }

            state.graphs.forEach(graph => {
                const version = activeVersion(graph);
                const card = makeElement('article', 'graph-card');
                const header = makeElement('header', 'graph-card-header');
                const titleBox = makeElement('div', 'graph-card-title');
                titleBox.append(
                    makeElement('h3', '', version.titre || graph.titre),
                    makeElement('p', '', version.description || ''),
                    makeElement('p', 'graph-version-active', `Version ${version.version} · ${formatDate(version.date_modification || version.date_creation)}`)
                );
                const count = graph.versions.length;
                header.append(titleBox, makeElement('span', 'count-badge', `${count} version${count > 1 ? 's' : ''}`));

                const image = makeElement('div', 'graph-card-image');
                const imageUrl = graphUrl(version.lien_imagegraph);
                if (imageUrl) {
                    const img = makeElement('img');
                    img.src = imageUrl;
                    img.alt = version.titre || graph.titre;
                    img.title = 'Exécuter cette version';
                    img.addEventListener('click', () => executeVersion(graph, version));
                    image.append(img);
                } else {
                    const icon = makeElement('i', 'fas fa-chart-bar fa-3x');
                    icon.title = 'Exécuter cette version';
                    icon.addEventListener('click', () => executeVersion(graph, version));
                    image.append(icon);
                }

                const footer = makeElement('footer', 'graph-card-footer');
                const edit = makeElement('button', 'btn btn-outline', 'Modifier');
                edit.type = 'button';
                edit.addEventListener('click', () => {
                    window.open(`creer.php?mode=modification&id=${version.id}`, '_self');
                });
                const versions = makeElement('button', 'btn btn-outline', 'Versions');
                versions.type = 'button';
                versions.addEventListener('click', event => openVersions(graph.idgraphe_origine, event.currentTarget));
                const execute = makeElement('button', 'btn', 'Exécuter');
                execute.type = 'button';
                execute.addEventListener('click', () => executeVersion(graph, activeVersion(graph)));
                footer.append(edit, versions, execute);
                card.append(header, image, footer);
                grid.append(card);
            });
        }

        function renderCards() {
            const grid = byId('cardsGrid');
            grid.replaceChildren();
            renderFolders(state.folders, grid);
            renderGraphs(grid);
        }

        function renderVersions(graph) {
            versionsList.replaceChildren();
            graph.versions.forEach(version => {
                const item = document.createElement('li');
                const row = makeElement('div', `version-row${version.id === activeVersion(graph).id ? ' selected' : ''}`);
                const select = makeElement('button', 'version-select');
                const edit = makeElement('button', 'version-edit', 'Modifier');
                const execute = makeElement('button', 'version-execute', 'Exécuter');
                const text = makeElement('span');
                const name = makeElement('strong', '', `Version ${version.version}`);
                const date = makeElement('time', '', formatDate(version.date_modification || version.date_creation));
                const current = makeElement('span', 'version-state', version.id === activeVersion(graph).id ? 'Actuelle' : 'Choisir');

                select.type = 'button';
                select.setAttribute('aria-pressed', String(version.id === activeVersion(graph).id));
                date.dateTime = version.date_modification || version.date_creation || '';
                text.append(name, date);
                select.append(text, current);
                select.addEventListener('click', () => {
                    state.active[graph.idgraphe_origine] = version.id;
                    renderCards();
                    renderVersions(graph);
                });

                edit.type = 'button';
                edit.setAttribute('aria-label', `Modifier la version ${version.version}`);
                edit.addEventListener('click', event => openVersionEditor(graph, version, event.currentTarget));
                execute.type = 'button';
                execute.setAttribute('aria-label', `Exécuter la version ${version.version}`);
                execute.addEventListener('click', () => executeVersion(graph, version));
                row.append(select, edit, execute);
                item.append(row);
                versionsList.append(item);
            });
        }

        async function openVersionEditor(graph, version, trigger) {
            state.selectedRoot = graph.idgraphe_origine;
            state.editingId = version.id;
            addVersionForm.reset();
            versionError.textContent = '';
            fileStatus.textContent = 'Chargement des données…';
            byId('addVersionTitle').textContent = 'Modifier la version';
            byId('newVersionLabel').textContent = `Version ${version.version} · ${formatDate(version.date_creation)}`;
            byId('addVersionIntro').textContent = 'Modifiez les données puis enregistrez. La requête et la forme du graphique seront conservées.';
            versionData.disabled = true;
            versionFile.disabled = true;
            saveVersionButton.disabled = true;
            openModal(addVersionModal, trigger);

            try {
                const url = graphUrl(version.lien_donnees);
                if (!url) {
                    throw new Error('Aucun fichier de données n’est associé à cette version.');
                }
                const response = await fetch(url);
                const contentType = response.headers.get('Content-Type') || '';
                if (!response.ok || response.redirected || contentType.includes('text/html')) {
                    throw new Error('Impossible de charger les données de cette version.');
                }
                const content = await response.text();
                if (state.editingId !== version.id) {
                    return;
                }
                versionData.value = content;
                versionData.disabled = false;
                versionFile.disabled = false;
                saveVersionButton.disabled = false;
                fileStatus.textContent = 'Données actuelles chargées';
            } catch (error) {
                if (state.editingId !== version.id) {
                    return;
                }
                versionError.textContent = error.message;
                fileStatus.textContent = '';
            }
        }

        function openVersions(rootId, trigger) {
            const graph = state.graphs.find(item => item.idgraphe_origine === rootId);
            if (!graph) {
                return;
            }
            state.selectedRoot = rootId;
            byId('versionsContext').textContent = graph.titre;
            byId('versionsHint').textContent = graph.peut_versionner
                ? 'Sélectionnez une version, exécutez-la ou ajoutez un nouveau jeu de données.'
                : 'Requête SQL ou valeurs du graphe origine manquantes : ajout de version indisponible.';
            byId('addVersionButton').disabled = !graph.peut_versionner;
            renderVersions(graph);
            openModal(versionsModal, trigger);
        }

        async function loadGraphs(folderId) {
            state.folder = folderId === null || folderId === undefined || folderId === '' ? null : parseInt(folderId, 10);
            const url = 'get_graphes_versions.php' + (state.folder ? `?dossier=${state.folder}` : '');
            try {
                const data = await fetchJson(url);
                state.graphs = data.graphes || [];
                state.graphs.forEach(graph => {
                    const activeId = state.active[graph.idgraphe_origine];
                    if (!graph.versions.some(version => version.id === activeId)) {
                        state.active[graph.idgraphe_origine] = graph.versions[graph.versions.length - 1].id;
                    }
                });
                state.folders = data.dossiers || [];
                renderCrumbs(data.chemin || []);
                renderCards();
            } catch (error) {
                byId('cardsGrid').textContent = error.message;
            }
        }

        byId('createGraphBtn').addEventListener('click', () => window.open('creer.html', '_self'));

        byId('newFolderButton').addEventListener('click', async () => {
            const name = prompt('Nom du nouveau dossier :');
            if (!name || !name.trim()) {
                return;
            }
            const body = new URLSearchParams({ nom: name.trim(), parent: state.folder ?? '' });
            const result = await fetchJson('creer_dossier.php', { method: 'POST', body });
            if (result.success) {
                await loadGraphs(state.folder);
            } else {
                showToast(result.error || 'Création du dossier impossible.');
            }
        });

        byId('addVersionButton').addEventListener('click', event => {
            const graph = selectedGraph();
            if (!graph || !graph.peut_versionner) {
                showToast('Ce graphe ne contient pas les informations requises pour créer une version.');
                return;
            }
            state.editingId = null;
            addVersionForm.reset();
            versionError.textContent = '';
            fileStatus.textContent = '';
            byId('addVersionTitle').textContent = 'Ajouter une version';
            byId('addVersionIntro').textContent = 'La requête du graphe origine sera réutilisée avec ce nouveau jeu de données.';
            versionData.disabled = false;
            versionFile.disabled = false;
            saveVersionButton.disabled = false;
            const nextVersion = Math.max(...graph.versions.map(version => version.version)) + 1;
            byId('newVersionLabel').textContent = `Version ${nextVersion} · date du jour`;
            openModal(addVersionModal, event.currentTarget);
        });

        versionFile.addEventListener('change', () => {
            const file = versionFile.files && versionFile.files[0];
            if (!file) {
                return;
            }
            const reader = new FileReader();
            reader.onload = () => {
                const content = String(reader.result || '');
                const lineCount = content.split(/\r\n|\r|\n/).filter(line => line.trim() !== '').length;
                versionData.value = content;
                versionError.textContent = '';
                fileStatus.textContent = `${file.name} · ${lineCount} ligne${lineCount > 1 ? 's' : ''}`;
                versionFile.value = '';
            };
            reader.onerror = () => {
                versionError.textContent = 'Impossible de lire ce fichier.';
                versionFile.value = '';
            };
            reader.readAsText(file, 'UTF-8');
        });

        addVersionForm.addEventListener('submit', async event => {
            event.preventDefault();
            const graph = selectedGraph();
            const data = versionData.value.trim();
            const editingId = state.editingId;
            if (!graph) {
                return;
            }
            if (!data) {
                versionError.textContent = 'Ajoutez des données ou chargez un fichier avant d’enregistrer.';
                versionData.focus();
                return;
            }

            const payload = { id: String(editingId || graph.idgraphe_origine), data: data };
            if (editingId) {
                payload.edit_id = String(editingId);
            }

            saveVersionButton.disabled = true;
            versionError.textContent = '';
            try {
                const result = await fetchJson('creer_version_graphe.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: new URLSearchParams(payload)
                });
                if (!result.success) {
                    throw new Error(result.error || 'Erreur lors de l’enregistrement de la version.');
                }
                state.active[graph.idgraphe_origine] = result.id;
                closeModal(addVersionModal);
                await loadGraphs(state.folder);
                const updated = selectedGraph();
                if (updated) {
                    renderVersions(updated);
                }
                showToast(editingId
                    ? `Version ${result.version} modifiée · colonnes vérifiées.`
                    : `Version ${result.version} enregistrée · colonnes vérifiées.`);
            } catch (error) {
                versionError.textContent = error.message;
            } finally {
                saveVersionButton.disabled = false;
            }
        });

        document.querySelectorAll('[data-close]').forEach(button => {
            button.addEventListener('click', () => closeModal(byId(button.dataset.close)));
        });

        document.querySelectorAll('.version-modal').forEach(modal => {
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
            const openModals = Array.from(document.querySelectorAll('.version-modal:not([hidden])'));
            const topModal = openModals[openModals.length - 1];
            if (topModal) {
                closeModal(topModal);
            }
        });

        window.addEventListener('DOMContentLoaded', () => loadGraphs(null));
    </script>
</body>
</html>
