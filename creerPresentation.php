<?php
require_once __DIR__ . '/analyse_bootstrap.php';
$analyseCsrfToken = analyseCsrfToken();
$analyseFlash = analyseConsumeFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="analyse-csrf" content="<?= analyseEscape($analyseCsrfToken) ?>">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Créer une Présentation</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="./style2.css">
    <link rel="stylesheet" href="assets/analyses.css">
    <script src="https://cdn.jsdelivr.net/npm/dompurify@3.2.4/dist/purify.min.js" defer></script>
    <script src="assets/analysis-picker.js" defer></script>
    <script src="assets/presentation-analyses.js" defer></script>
    <style>
        /* Styles de la popup de sélection des graphes (à déplacer dans style2.css si voulu) */
        #graph-modal { display: none; position: fixed; z-index: 1000; left: 0; top: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); }
        #graph-modal .modal-content { background: #fff; margin: 80px auto; padding: 20px; width: 500px; max-height: 70vh; overflow-y: auto; border-radius: 8px; position: relative; }
        #graph-modal .close-modal { position: absolute; top: 10px; right: 15px; font-size: 24px; cursor: pointer; }
        .graph-list { list-style: none; padding: 0; margin: 0; }
        .graph-list li { display: flex; align-items: center; gap: 12px; padding: 10px; border: 1px solid #ddd; border-radius: 6px; margin-bottom: 8px; cursor: pointer; }
        .graph-list li:hover { background: #f0f4ff; }
        .graph-list img { width: 80px; height: 50px; object-fit: contain; border: 1px solid #eee; background: #fafafa; }
    </style>
</head>
<body>
    <!-- Popup de confirmation -->
    <div class="popup" id="confirmationPopup">
        <div class="popup-content">
            <h3>Attention</h3>
            <p>Voulez-vous abandonner la saisie ?</p>
            <div class="popup-actions">
                <button class="popup-button yes" onclick="confirmBack()">Oui</button>
                <button class="popup-button no" onclick="cancelBack()">Non</button>
            </div>
        </div>
    </div>

    <!-- Menu gauche -->
    <div class="sidebar">
         <?php include 'menu.php'; ?>
    </div>

     <!-- Contenu principal -->
    <div class="main-content">
        <?php if ($analyseFlash): ?>
            <div class="analyses-alert <?= $analyseFlash['type'] === 'success' ? '' : 'error' ?>" role="status"><?= analyseEscape((string) $analyseFlash['message']) ?></div>
        <?php endif; ?>
        <div class="header">
            <h1 class="page-title" style="margin-left: 30px;">Créer une Présentation PowerPoint</h1>
            <div class="header-actions">
                <button class="back-button" onclick="showConfirmationPopup()">
                    <i class="fas fa-arrow-left"></i> Retour
                </button>
                <button type="button" class="save-button" id="insert-analysis-presentation">
                    <i class="fas fa-magnifying-glass-chart"></i> Insérer une analyse
                </button>
                <button class="save-button" onclick="savePresentation()">
                    <i class="fas fa-save"></i> Enregistrer
                </button>
                <button class="export-button">
                    <i class="fas fa-file-pdf"></i> Export PDF
                </button>
                <button class="export-button">
                    <i class="fas fa-file-powerpoint"></i> Export PPT
                </button>
            </div>
        </div>

        <!-- LE NOM DE LA PRÉSENTATION EST PLACÉ ICI, HORS DES PARTIES DYNAMIQUES -->
        <div class="global-presentation-info" style="margin: 20px 30px;">
            <div class="comment-container">
                <textarea id="presentation-name" placeholder="Ajouter un nom à votre présentation" style="width: 100%; min-height: 40px; font-size: 16px; font-weight: bold; padding: 10px; border: 1px solid #ddd; border-radius: 6px; resize: none;"></textarea>
            </div>
        </div>

        <div class="presentation-section" data-partie-id="1">
            <!-- Le textarea du nom a été retiré d'ici pour éviter sa suppression lors du vidage de partie -->
            <button id="addTitleButton" data-partie-id="1" class="add-title-button">Ajouter une page de garde</button>
            <button class="delete-part-button" title="Supprimer cette partie">
                <i class="fas fa-trash"></i> Supprimer la partie
            </button>

            <!-- Conteneur pour la page de garde -->
            <div class="cover-container" style="margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; display: none;">
                <h3 class="cover-title"></h3>
                <p class="cover-subtitle"></p>
                <p class="cover-author"></p>
                <p class="cover-date"></p>
                <img class="cover-image" style="max-width: 200px; max-height: 200px; display: none;" alt="Image de la page de garde">
            </div>

            <!-- Grille des slides -->
            <div class="slides-grid">

                <div class="slide-card" data-slide-id="1" data-partie="1">
                    <div class="card-header">
                        <input type="text" placeholder="Titre du slide" value="Slide 1">
                    </div>
                    <div class="graph-image-container">
                        <img class="slide-image" data-slide-id="1" src="" alt="Image du graphe">
                    </div>
                    <div class="card-body">
                        <div class="graph-icons">
                            <button class="add-graph-button" data-slide-id="1">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button class="remove-graph-button" onclick="removeGraph(this)">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="comment-container">
                        <textarea placeholder="Ajouter un commentaire..."></textarea>
                    </div>
                    <div class="card-actions">
                        <div class="left-actions">
                            <label><input name="showValueTable" type="checkbox"/> Afficher le tableau de valeur</label>
                        </div>
                        <button class="delete-card-button" title="Supprimer le slide" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <div class="slide-card" data-slide-id="2" data-partie="1">
                    <div class="card-header">
                        <input type="text" placeholder="Titre du slide" value="Slide 2">
                    </div>
                    <div class="graph-image-container">
                        <img class="slide-image" data-slide-id="2" src="" alt="Image du graphe">
                    </div>
                    <div class="card-body">
                        <div class="graph-icons">
                            <button class="add-graph-button" data-slide-id="2">
                                <i class="fas fa-plus"></i>
                            </button>
                            <button class="remove-graph-button" onclick="removeGraph(this)">
                                <i class="fas fa-minus"></i>
                            </button>
                        </div>
                    </div>
                    <div class="comment-container">
                        <textarea placeholder="Ajouter un commentaire..."></textarea>
                    </div>
                    <div class="card-actions">
                        <div class="left-actions">
                            <label><input name="showValueTable" type="checkbox"/> Afficher le tableau de valeur</label>
                        </div>
                        <button class="delete-card-button" title="Supprimer le slide" onclick="this.parentElement.parentElement.remove()">
                            <i class="fas fa-trash"></i>
                        </button>
                    </div>
                </div>

                <!-- Bouton pour ajouter une nouvelle carte -->
                <div class="add-slide-card" onclick="addSlideCard(1)">
                    <i class="fas fa-plus-circle"></i>
                    <span>Ajouter un nouveau slide</span>
                </div>
            </div>
        </div>
        <div class="add-partie" onclick="addPartie()">
            <i class="fas fa-plus-circle"></i>
            <span>Ajouter une nouvelle partie</span>
        </div>
        <section class="analysis-insert-card" id="presentation-analyses" hidden>
            <h2>Analyses insérées</h2>
            <p class="analysis-form-help">Ces slides sont conservés lors de l’enregistrement des graphiques.</p>
            <div id="presentation-analyses-list" class="analysis-presentation-list"></div>
        </section>
    </div>

    <div class="modal" id="graphTitleModal" style="display: none;">
        <div class="modal-content">
            <span class="close">×</span>
            <form id="graphForm">
                <label for="graphTitle">Titre:</label>
                <input id="graphTitle" name="graphTitle" required="" type="text">
                <label for="graphSubtitle">Sous-titre:</label>
                <input id="graphSubtitle" name="graphSubtitle" type="text">
                <label for="graphAuthor">Auteur:</label>
                <input id="graphAuthor" name="graphAuthor" type="text">
                <label for="graphDate">Date:</label>
                <input id="graphDate" name="graphDate" type="date">
                <div style="margin: 10px 0;">
                    <label>Image :</label>
                    <div>
                        <img id="graphImagePreview" style="max-width: 200px; max-height: 200px; display: none;" alt="Prévisualisation de l'image">
                    </div>
                    <button type="button" id="uploadImageBtn" style="margin-top: 5px;">Importer une image</button>
                    <input type="file" id="graphImageInput" accept="image/*" style="display: none;">
                </div>
                <button type="submit">Valider</button>
            </form>
        </div>
    </div>

    <!-- Modale pour sélectionner un graphe -->
    <div id="graph-modal" class="modal">
        <div class="modal-content">
            <span class="close-modal">×</span>
            <h3>Sélectionner un graphe</h3>
            <ul id="graph-list" class="graph-list">
                <!-- La liste des graphes sera insérée ici dynamiquement -->
            </ul>
        </div>
    </div>

    <script>
        // Compteur pour les IDs uniques
        let slideCounter = 2;
        const presentationGraphs = {};
        window.presentationGraphs = presentationGraphs;
        let partieCounter = 1;
        const presentationCovers = {};
        var currentPresentationId = null; // null si création, entier si modification


        // ========== Popup de confirmation ==========
        function showConfirmationPopup() {
            document.getElementById('confirmationPopup').style.display = 'flex';
        }
        function confirmBack() {
            window.location.href = 'Presentations.html';
        }
        function cancelBack() {
            document.getElementById('confirmationPopup').style.display = 'none';
        }

        // ========== Délégation : boutons "+" de tous les slides ==========
        // Couvre les slides du HTML initial ET ceux ajoutés dynamiquement
        document.addEventListener('click', function (event) {
            const addBtn = event.target.closest('.add-graph-button');
            if (addBtn) {
                const slideId = addBtn.dataset.slideId || addBtn.closest('.slide-card').dataset.slideId;
                openGraphModal(slideId);
            }
        });

        // ========== Popup de sélection des graphes ==========
        async function fetchGraphs() {
            try {
                const response = await fetch('fetch_graphes.php');
                if (!response.ok) {
                    throw new Error('Erreur lors de la récupération des graphes');
                }
                const graphs = await response.json();
                return Array.isArray(graphs) ? graphs : [];
            } catch (error) {
                console.error('Erreur :', error);
                return [];
            }
        }

        async function openGraphModal(slideId) {
            const graphs = await fetchGraphs();

            const modal = document.getElementById('graph-modal');
            const graphList = document.getElementById('graph-list');

            // Vider la liste existante
            graphList.innerHTML = '';

            if (graphs.length === 0) {
                const li = document.createElement('li');
                li.textContent = 'Aucun graphe disponible.';
                graphList.appendChild(li);
            }

            // Ajouter chaque graphe : vignette + titre
            graphs.forEach(graph => {
                const li = document.createElement('li');
                li.dataset.graphId = graph.id;
                li.dataset.graphImageUrl = graph.lien_imagegraph;

                const img = document.createElement('img');
                img.src = graph.lien_imagegraph || '';
                img.alt = graph.titre;

                const span = document.createElement('span');
                span.textContent = graph.titre;

                li.appendChild(img);
                li.appendChild(span);

                li.addEventListener('click', () => {
                    selectGraph(slideId, graph.id, graph.titre, graph.lien_imagegraph);
                    modal.style.display = 'none';
                });
                graphList.appendChild(li);
            });

            modal.style.display = 'block';
        }

        function selectGraph(slideId, graphId, graphTitle, graphImageUrl) {
            const slideCard = document.querySelector(`.slide-card[data-slide-id="${slideId}"]`);
            if (!slideCard) {
                console.error(`Slide ${slideId} introuvable.`);
                return;
            }
            const slideImage = slideCard.querySelector('.slide-image');

            if (slideImage && graphImageUrl) {
                slideImage.src = graphImageUrl;
                slideImage.style.display = 'block';
                slideImage.alt = graphTitle;
            }

            presentationGraphs[slideId] = graphId;
            console.log("Associations actuelles :", presentationGraphs);
        }

        function removeGraph(button) {
            const slideCard = button.closest('.slide-card');
            const slideId = slideCard.dataset.slideId;
            const slideImage = slideCard.querySelector('.slide-image');
            if (slideImage) {
                slideImage.src = '';
            }
            delete presentationGraphs[slideId];
            console.log("Associations après suppression :", presentationGraphs);
        }

        // ========== Import d'image (page de garde) ==========
        document.addEventListener('DOMContentLoaded', function () {
            const uploadBtn = document.getElementById('uploadImageBtn');
            const imageInput = document.getElementById('graphImageInput');
            const imagePreview = document.getElementById('graphImagePreview');

            uploadBtn.addEventListener('click', function () {
                imageInput.click();
            });

            imageInput.addEventListener('change', function (e) {
                const file = e.target.files[0];
                if (file) {
                    const reader = new FileReader();
                    reader.onload = function (event) {
                        imagePreview.src = event.target.result;
                        imagePreview.style.display = 'block';
                    };
                    reader.readAsDataURL(file);
                }
            });
        });

        // ========== Ajout de slides ==========
        function addSlideCard(partieId) {
            slideCounter++;
            const partie = document.querySelector(`.presentation-section[data-partie-id="${partieId}"]`);
            const slidesGrid = partie.querySelector('.slides-grid');
            const addSlideCardButton = partie.querySelector('.add-slide-card');

            const newSlideCard = document.createElement('div');
            newSlideCard.className = 'slide-card';
            newSlideCard.dataset.slideId = slideCounter;
            newSlideCard.dataset.partie = partieId;

            newSlideCard.innerHTML = `
                <div class="card-header">
                    <input type="text" placeholder="Titre du slide" value="Nouveau Slide">
                </div>
                <div class="graph-image-container">
                    <img class="slide-image" src="" alt="Image du graphe">
                </div>
                <div class="card-body">
                    <div class="graph-icons">
                        <button class="add-graph-button" data-slide-id="${slideCounter}">
                            <i class="fas fa-plus"></i>
                        </button>
                        <button class="remove-graph-button" onclick="removeGraph(this)">
                            <i class="fas fa-minus"></i>
                        </button>
                    </div>
                </div>
                <div class="comment-container">
                    <textarea placeholder="Ajouter un commentaire..."></textarea>
                </div>
                <div class="card-actions">
                    <div class="left-actions">
                        <label><input name="showValueTable" type="checkbox"/> Afficher le tableau de valeur</label>
                    </div>
                    <button class="delete-card-button" title="Supprimer le slide" onclick="this.parentElement.parentElement.remove()">
                        <i class="fas fa-trash"></i>
                    </button>
                </div>
            `;

            slidesGrid.insertBefore(newSlideCard, addSlideCardButton);
            // Le bouton "+" est géré par le listener délégué, rien à ajouter ici
        }

        // ========== Ajout de parties ==========
        function addPartie() {
            partieCounter++;
            slideCounter++;
            const addPartieBtn = document.querySelector('.add-partie');
            const mainContent = document.querySelector('.main-content');

            const newPartie = document.createElement('div');
            newPartie.className = 'partie';
            newPartie.dataset.partieId = partieCounter;

            newPartie.innerHTML = `
                <div class="presentation-section" data-partie-id="${partieCounter}">
                    <button class="add-title-button" data-partie-id="${partieCounter}">Ajouter une page de garde</button>
                    <button class="delete-part-button" title="Supprimer cette partie">
                        <i class="fas fa-trash"></i> Supprimer la partie
                    </button>

                    <div class="cover-container" style="margin: 20px 0; padding: 15px; border: 1px solid #ddd; border-radius: 5px; display: none;">
                        <h3 class="cover-title"></h3>
                        <p class="cover-subtitle"></p>
                        <p class="cover-author"></p>
                        <p class="cover-date"></p>
                        <img class="cover-image" style="max-width: 200px; max-height: 200px; display: none;" alt="Image de la page de garde">
                    </div>

                    <div class="slides-grid">
                        <div class="slide-card" data-slide-id="${slideCounter}" data-partie="${partieCounter}">
                            <div class="card-header">
                                <input type="text" placeholder="Titre du slide" value="Nouveau Slide">
                            </div>
                            <div class="graph-image-container">
                                <img class="slide-image" src="" alt="Image du graphe">
                            </div>
                            <div class="card-body">
                                <div class="graph-icons">
                                    <button class="add-graph-button" data-slide-id="${slideCounter}">
                                        <i class="fas fa-plus"></i>
                                    </button>
                                    <button class="remove-graph-button" onclick="removeGraph(this)">
                                        <i class="fas fa-minus"></i>
                                    </button>
                                </div>
                            </div>
                            <div class="comment-container">
                                <textarea placeholder="Ajouter un commentaire..."></textarea>
                            </div>
                            <div class="card-actions">
                                <div class="left-actions">
                                    <label><input name="showValueTable" type="checkbox"/> Afficher le tableau de valeur</label>
                                </div>
                                <button class="delete-card-button" title="Supprimer le slide" onclick="this.parentElement.parentElement.remove()">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                        <div class="add-slide-card">
                            <i class="fas fa-plus-circle"></i>
                            <span>Ajouter un nouveau slide</span>
                        </div>
                    </div>
                </div>
            `;
            mainContent.insertBefore(newPartie, addPartieBtn);

            newPartie.querySelector('.add-slide-card').addEventListener('click', function () {
                addSlideCard(partieCounter);
            });
            newPartie.querySelector('.delete-part-button').addEventListener('click', function () {
                deletePart(this);
            });
        }

        // ========== Suppression de partie ==========
        function deletePart(button) {
            const partSection = button.closest('.presentation-section');
            if (!partSection) return;

            const partieId = partSection.dataset.partieId;

            partSection.querySelectorAll('.slide-card').forEach(slideCard => {
                const slideId = slideCard.dataset.slideId;
                if (slideId && presentationGraphs[slideId]) {
                    delete presentationGraphs[slideId];
                }
            });
            delete presentationCovers[partieId];

            const partieContainer = partSection.closest('.partie') || partSection;
            partieContainer.remove();
        }

        
                // ========== Sauvegarde =========      
           async function savePresentation() {
            // 1. Récupération du nom de la présentation nettoyé
            const nameInput = document.getElementById('presentation-name');
            let presentationName = nameInput ? nameInput.value.trim() : '';
            
            // Supprime les retours à la ligne ou espaces superflus pour le test
            presentationName = presentationName.replace(/[\r\n]+/g, " ").trim();

            if (!presentationName || presentationName === "" || presentationName === "Nom présentation") {
                alert("Veuillez donner un nom valide à votre présentation.");
                return;
            }

            const slides = [];
            document.querySelectorAll('.slide-card').forEach(slideCard => {
                const slideId = slideCard.dataset.slideId;
                const partie = slideCard.dataset.partie;
                if (!slideId) return;

                const titleInput = slideCard.querySelector('.card-header input');
                const slideTitle = titleInput ? titleInput.value : `Slide ${slideId}`;
                const slideComment = slideCard.querySelector('.comment-container textarea').value;
                const graphId = presentationGraphs[slideId] !== undefined ? presentationGraphs[slideId] : null;

                slides.push({
                    id_graphe: graphId,
                    titre: slideTitle,
                    ordre: parseInt(slideId),
                    partie: partie,
                    commentaire: slideComment
                });
            });

            // 3. Extraction des covers depuis l'objet global
            const covers = [];
            for (const [partieId, coverData] of Object.entries(presentationCovers)) {
                covers.push({
                    partie_id: partieId,
                    titre: coverData.titre,
                    sous_titre: coverData.sousTitre,
                    auteur: coverData.auteur,
                    date: coverData.date,
                    image: coverData.image
                });
            }

            // 4. Mise au format URLSearchParams (Variables simples compatibles $_POST)
            const params = new URLSearchParams();
            params.append('nom', presentationName);
             // Dans savePresentation(), juste sous la ligne : params.append('nom', presentationName);
            if (currentPresentationId) {
                params.append('id_presentation', currentPresentationId);
            }

            slides.forEach((slide, index) => {
                params.append(`slides[${index}][id_graphe]`, slide.id_graphe ?? '');
                params.append(`slides[${index}][titre]`, slide.titre);
                params.append(`slides[${index}][ordre]`, slide.ordre);
                params.append(`slides[${index}][partie]`, slide.partie);
                params.append(`slides[${index}][commentaire]`, slide.commentaire);
            });

            covers.forEach((cover, index) => {
                params.append(`covers[${index}][partie_id]`, cover.partie_id);
                params.append(`covers[${index}][titre]`, cover.titre);
                params.append(`covers[${index}][sous_titre]`, cover.sous_titre);
                params.append(`covers[${index}][auteur]`, cover.auteur);
                params.append(`covers[${index}][date]`, cover.date);
                params.append(`covers[${index}][image]`, cover.image);
            });

            try {
                const response = await fetch('save_presentation.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString()
                });
                
                const result = await response.json(); // On attend une réponse JSON propre du PHP
                
                if (response.ok && result.success) {
                    alert("Présentation enregistrée avec succès !");
                    console.log("Détails sauvegarde :", result);
                    // Redirection automatique
                    window.location.href = 'presentations.php';
                } else {
                    alert("Erreur lors de la sauvegarde : " + (result.error || "Inconnue"));
                }
            } catch (error) {
                console.error("Erreur lors de la sauvegarde :", error);
                alert("Une erreur réseau ou serveur est survenue.");
            }
        }
        


        // ========== Page de garde ==========
        document.addEventListener('click', function (event) {
            const button = event.target.closest('.add-title-button');
            if (!button) return;

            const partieId = button.closest('.presentation-section').dataset.partieId;
            const modal = document.getElementById('graphTitleModal');
            modal.dataset.partieId = partieId;

            const action = button.dataset.action;
            if (action === 'modify' && presentationCovers[partieId]) {
                const coverData = presentationCovers[partieId];
                document.getElementById('graphTitle').value = coverData.titre || '';
                document.getElementById('graphSubtitle').value = coverData.sousTitre || '';
                document.getElementById('graphAuthor').value = coverData.auteur || '';
                document.getElementById('graphDate').value = coverData.date || '';

                const imagePreview = document.getElementById('graphImagePreview');
                if (coverData.image) {
                    imagePreview.src = coverData.image;
                    imagePreview.style.display = 'block';
                } else {
                    imagePreview.style.display = 'none';
                }
            } else {
                document.getElementById('graphForm').reset();
                document.getElementById('graphImagePreview').style.display = 'none';
            }

            modal.style.display = 'block';
        });

        document.getElementById('graphForm').addEventListener('submit', function (event) {
            event.preventDefault();

            const titre = document.getElementById('graphTitle').value;
            const sousTitre = document.getElementById('graphSubtitle').value;
            const auteur = document.getElementById('graphAuthor').value;
            const date = document.getElementById('graphDate').value;
            const imagePreview = document.getElementById('graphImagePreview');
            const imageSrc = imagePreview.style.display === 'block' ? imagePreview.src : null;

            const partieId = document.getElementById('graphTitleModal').dataset.partieId;
            if (!partieId) {
                alert("Erreur : Impossible de déterminer la partie.");
                return;
            }

            presentationCovers[partieId] = {
                titre: titre,
                sousTitre: sousTitre,
                auteur: auteur,
                date: date,
                image: imageSrc
            };

            displayCoverInPart(partieId, presentationCovers[partieId]);
            document.getElementById('graphTitleModal').style.display = 'none';
            updateCoverButton(partieId, true);
        });

        function displayCoverInPart(partieId, coverData) {
            const partSection = document.querySelector(`.presentation-section[data-partie-id="${partieId}"]`);
            if (!partSection) return;

            const coverContainer = partSection.querySelector('.cover-container');
            if (!coverContainer) return;

            coverContainer.querySelector('.cover-title').textContent = coverData.titre || '';
            coverContainer.querySelector('.cover-subtitle').textContent = coverData.sousTitre || '';
            coverContainer.querySelector('.cover-author').textContent = `Auteur: ${coverData.auteur || ''}`;
            coverContainer.querySelector('.cover-date').textContent = `Date: ${coverData.date || ''}`;

            const coverImage = coverContainer.querySelector('.cover-image');
            if (coverData.image) {
                coverImage.src = coverData.image;
                coverImage.style.display = 'block';
            } else {
                coverImage.style.display = 'none';
            }

            coverContainer.style.display = 'block';
        }

        function updateCoverButton(partieId, hasCover) {
            const partSection = document.querySelector(`.presentation-section[data-partie-id="${partieId}"]`);
            if (!partSection) return;

            const button = partSection.querySelector('.add-title-button');
            if (!button) return;

            if (hasCover) {
                button.dataset.action = 'modify';
                button.innerHTML = '<i class="fas fa-edit"></i> Modifier la page de garde';
            } else {
                button.dataset.action = 'add';
                button.innerHTML = '<i class="fas fa-plus"></i> Ajouter une page de garde';
            }
        }

        // ========== Fermeture des modales (une seule fois chacune) ==========
        document.querySelector('#graphTitleModal .close').addEventListener('click', function () {
            document.getElementById('graphTitleModal').style.display = 'none';
        });

        document.querySelector('#graph-modal .close-modal').addEventListener('click', function () {
            document.getElementById('graph-modal').style.display = 'none';
        });

        window.addEventListener('click', function (event) {
            if (event.target === document.getElementById('graphTitleModal')) {
                document.getElementById('graphTitleModal').style.display = 'none';
            }
            if (event.target === document.getElementById('graph-modal')) {
                document.getElementById('graph-modal').style.display = 'none';
            }
        });

                // ========== Chargement d'une présentation existante ==========
        async function loadPresentationFromId() {
            const urlParams = new URLSearchParams(window.location.search);
            const id = urlParams.get('id');
            if (!id) return; // Mode création standard, on ne fait rien

            currentPresentationId = parseInt(id);
            console.log("Mode édition activé pour la présentation ID :", currentPresentationId);

            try {
                const response = await fetch(`get_presentation.php?id=${currentPresentationId}`);
                if (!response.ok) throw new Error("Impossible de charger les données.");
                
                const data = await response.json();
                if (!data.success) return;

                // 1. Assigner le nom
                document.getElementById('presentation-name').value = data.nom;

                // Vider la structure par défaut (partie 1 initiale) du DOM pour reconstruire proprement
                document.querySelectorAll('.presentation-section').forEach(el => el.closest('.partie')?.remove() || el.remove());
                
                // Trouver les identifiants uniques de parties présentes
                const partiesInitiales = [...new Set(data.slides.map(s => parseInt(s.partie)))];
                const partiesCovers = data.covers.map(c => parseInt(c.partie_id));
                const toutesLesParties = [...new Set([...partiesInitiales, ...partiesCovers])].sort((a, b) => a - b);

                if (toutesLesParties.length === 0) toutesLesParties.push(1);

                // 2. Recréer chaque partie
                toutesLesParties.forEach(pId => {
                    if (pId === 1) {
                        // On réinjecte la structure de la partie 1 épurée au début si absente
                        // Pour faire simple, on utilise la logique addPartie adaptée
                        partieCounter = 0; 
                    }
                    if (pId > partieCounter) {
                        partieCounter = pId - 1;
                    }
                    addPartie(); // Cette fonction crée le DOM et incrémente partieCounter
                });

                // 3. Réinjecter les pages de garde (Covers)
                data.covers.forEach(cover => {
                    presentationCovers[cover.partie_id] = {
                        titre: cover.titre,
                        sousTitre: cover.sousTitre,
                        auteur: cover.auteur,
                        date: cover.date,
                        image: cover.image
                    };
                    displayCoverInPart(cover.partie_id, presentationCovers[cover.partie_id]);
                    updateCoverButton(cover.partie_id, true);
                });

                // 4. Réinjecter les slides
                // On supprime d'abord les slides générés par défaut par addPartie() pour ne pas avoir de doublons
                document.querySelectorAll('.slide-card').forEach(card => card.remove());

                data.slides.forEach(slide => {
                    if (slide.ordre > slideCounter) slideCounter = slide.ordre;
                    
                    const partieSection = document.querySelector(`.presentation-section[data-partie-id="${slide.partie}"]`);
                    if (!partieSection) return;
                    const slidesGrid = partieSection.querySelector('.slides-grid');
                    const addSlideBtn = partieSection.querySelector('.add-slide-card');

                    const newSlideCard = document.createElement('div');
                    newSlideCard.className = 'slide-card';
                    newSlideCard.dataset.slideId = slide.ordre;
                    newSlideCard.dataset.partie = slide.partie;

                    newSlideCard.innerHTML = `
                        <div class="card-header">
                            <input type="text" placeholder="Titre du slide" value="${slide.titre}">
                        </div>
                        <div class="graph-image-container">
                            <img class="slide-image" src="${slide.lien_imagegraph || ''}" style="${slide.lien_imagegraph ? 'display:block;' : 'display:none;'}" alt="Image du graphe">
                        </div>
                        <div class="card-body">
                            <div class="graph-icons">
                                <button class="add-graph-button" data-slide-id="${slide.ordre}">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <button class="remove-graph-button" onclick="removeGraph(this)">
                                    <i class="fas fa-minus"></i>
                                </button>
                            </div>
                        </div>
                        <div class="comment-container">
                            <textarea placeholder="Ajouter un commentaire...">${slide.commentaire || ''}</textarea>
                        </div>
                        <div class="card-actions">
                            <div class="left-actions">
                                <label><input name="showValueTable" type="checkbox"/> Afficher le tableau de valeur</label>
                            </div>
                            <button class="delete-card-button" title="Supprimer le slide" onclick="this.parentElement.parentElement.remove()">
                                <i class="fas fa-trash"></i>
                            </button>
                        </div>
                    `;
                    slidesGrid.insertBefore(newSlideCard, addSlideBtn);
                    
                    if (slide.id_graphe) {
                        presentationGraphs[slide.ordre] = slide.id_graphe;
                    }
                });

            } catch (err) {
                console.error("Erreur lors de la récupération des données :", err);
            }
        }

        // Déclencher automatiquement le chargement dès que la page est prête
        document.addEventListener('DOMContentLoaded', loadPresentationFromId);

    </script>
</body>
</html> 