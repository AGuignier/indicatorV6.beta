<?php
// 1. Connexion à la base de données et comptage des éléments
require_once 'db_connect.php';

// Initialisation des compteurs par défaut
$nb_graphes = 0;
$nb_presentations = 0;
$nb_themes = 0;

try {
    // Récupération du nombre de graphes
    $res_graphes = $conn->query("SELECT COUNT(*) as total FROM utilisateurs_graphes");
    if ($res_graphes) {
        $row = $res_graphes->fetch_assoc();
        $nb_graphes = $row['total'];
    }

    // Récupération du nombre de présentations
    $res_pres = $conn->query("SELECT COUNT(*) as total FROM presentations");
    if ($res_pres) {
        $row = $res_pres->fetch_assoc();
        $nb_presentations = $row['total'];
    }

    // Récupération du nombre de thèmes
    $res_themes = $conn->query("SELECT COUNT(*) as total FROM themes");
    if ($res_themes) {
        $row = $res_themes->fetch_assoc();
        $nb_themes = $row['total'];
    }
} catch (Exception $e) {
    // Les compteurs restent à 0 en cas d'erreur de table
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indicator - Tableau de bord</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css" />
</head>
<body>

    <!-- Barre latérale -->
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>

    <!-- Contenu Principal -->
    <div class="main-content">
        
        <!-- En-tête principal -->
        <div class="header">
            <h1>Tableau de bord</h1>
            <button class="btn" id="createGraphBtn" onclick="window.open('creer.html')">
                <i class="fas fa-plus"></i> Créer un graphique
            </button>
        </div>

        <!-- SECTION 1 : Grandes Cartes Statistiques Colorées -->
        <div class="graphs-grid" style="margin-bottom: 40px; grid-template-columns: repeat(3, 1fr);">
            
            <!-- Carte : Graphes -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 280px; background: linear-gradient(135deg, #4361ee, #3f37c9); border: none; color: white; cursor: pointer;" onclick="window.location.href='graphes_liste.php'">
                <div class="graph-card-image" style="background: transparent; height: 160px; font-size: 3.5rem; color: white;">
                    <i class="fas fa-chart-line"></i>
                </div>
                <div class="graph-card-header" style="border-bottom: none; padding: 20px; text-align: center; margin-top: auto;">
                    <h3 style="color: white; font-size: 2.2rem; font-weight: 500; margin-bottom: 5px;"><?php echo $nb_graphes; ?></h3>
                    <p style="color: rgba(255, 255, 255, 0.8); font-size: 1rem;">Graphiques créés</p>
                </div>
            </div>

            <!-- Carte : Présentations -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 280px; background: linear-gradient(135deg, #4cc9f0, #4361ee); border: none; color: white; cursor: pointer;" onclick="window.location.href='presentations_liste.php'">
                <div class="graph-card-image" style="background: transparent; height: 160px; font-size: 3.5rem; color: white;">
                    <i class="fas fa-file-powerpoint"></i>
                </div>
                <div class="graph-card-header" style="border-bottom: none; padding: 20px; text-align: center; margin-top: auto;">
                    <h3 style="color: white; font-size: 2.2rem; font-weight: 500; margin-bottom: 5px;"><?php echo $nb_presentations; ?></h3>
                    <p style="color: rgba(255, 255, 255, 0.8); font-size: 1rem;">Présentations actives</p>
                </div>
            </div>

            <!-- Carte : Thèmes -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 280px; background: linear-gradient(135deg, #2196F3, #3f37c9); border: none; color: white; cursor: pointer;" onclick="window.location.href='themes_liste.php'">
                <div class="graph-card-image" style="background: transparent; height: 160px; font-size: 3.5rem; color: white;">
                    <i class="fas fa-palette"></i>
                </div>
                <div class="graph-card-header" style="border-bottom: none; padding: 20px; text-align: center; margin-top: auto;">
                    <h3 style="color: white; font-size: 2.2rem; font-weight: 500; margin-bottom: 5px;"><?php echo $nb_themes; ?></h3>
                    <p style="color: rgba(255, 255, 255, 0.8); font-size: 1rem;">Thèmes configurés</p>
                </div>
            </div>

        </div>

        <!-- SECTION 2 : Actualités et Conseils (3 Blocs) -->
        <div class="header" style="margin-bottom: 20px;">
            <h2>Actualités & Ressources</h2>
        </div>

        <div class="graphs-grid" style="margin-bottom: 40px; grid-template-columns: repeat(3, 1fr);">
            
            <!-- BLOC A : Slider d'Actualités Évolutif -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 250px; position: relative;">
                <div class="graph-card-header" style="background: #f8f9fa;">
                    <h3><i class="fas fa-newspaper" style="color: var(--primary); margin-right: 8px;"></i> Actualités</h3>
                </div>
                <div style="padding: 20px; flex-grow: 1; display: flex; align-items: center;">
                    <div class="news-slide" style="display: block;">
                        <h4 style="color: var(--dark); margin-bottom: 8px;">Version 2.4 disponible !</h4>
                        <p style="color: var(--gray); font-size: 0.9rem; line-height: 1.4;">Découvrez le nouveau moteur de rendu ultra-rapide pour vos graphiques en courbes.</p>
                    </div>
                    <div class="news-slide" style="display: none;">
                        <h4 style="color: var(--dark); margin-bottom: 8px;">Maintenance planifiée</h4>
                        <p style="color: var(--gray); font-size: 0.9rem; line-height: 1.4;">Le serveur de synchronisation sera optimisé dimanche prochain entre 2h et 4h du matin.</p>
                    </div>
                </div>
                <div class="graph-card-footer" style="justify-content: center; gap: 10px; background: transparent; padding: 10px;">
                    <span class="slide-dot" style="height: 8px; width: 8px; background-color: var(--primary); border-radius: 50%; cursor: pointer;" onclick="currentSlide(0)"></span>
                    <span class="slide-dot" style="height: 8px; width: 8px; background-color: #ccc; border-radius: 50%; cursor: pointer;" onclick="currentSlide(1)"></span>
                </div>
            </div>

            <!-- BLOC B : Liens & Tutoriels -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 250px;">
                <div class="graph-card-header" style="background: #f8f9fa;">
                    <h3><i class="fas fa-book-reader" style="color: var(--success); margin-right: 8px;"></i> Guides & Tutoriels</h3>
                </div>
                <div style="padding: 20px; display: flex; flex-direction: column; gap: 12px; justify-content: center; flex-grow: 1;">
                    <a href="docs/manuel.pdf" target="_blank" style="display: flex; align-items: center; color: var(--dark); text-decoration: none; font-size: 0.95rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--dark)'">
                        <i class="fas fa-file-pdf" style="color: #ff4444; width: 25px; font-size: 1.1rem;"></i> Manuel d'utilisation complet
                    </a>
                    <a href="tutos/tuto1.html" style="display: flex; align-items: center; color: var(--dark); text-decoration: none; font-size: 0.95rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--dark)'">
                        <i class="fas fa-video" style="color: #2196F3; width: 25px; font-size: 1.1rem;"></i> Tutoriel 1 : Créer son premier flux
                    </a>
                    <a href="tutos/tuto2.html" style="display: flex; align-items: center; color: var(--dark); text-decoration: none; font-size: 0.95rem; font-weight: 500; transition: color 0.2s;" onmouseover="this.style.color='var(--primary)'" onmouseout="this.style.color='var(--dark)'">
                        <i class="fas fa-video" style="color: #2196F3; width: 25px; font-size: 1.1rem;"></i> Tutoriel 2 : Configurer les palettes CSS
                    </a>
                </div>
            </div>

            <!-- BLOC C : Conseils IA -->
            <div class="graph-card" style="display: flex; flex-direction: column; min-height: 250px;">
                <div class="graph-card-header" style="background: #f8f9fa;">
                    <h3><i class="fas fa-brain" style="color: #9c27b0; margin-right: 8px;"></i> Conseils IA</h3>
                </div>
                <div style="padding: 20px; flex-grow: 1; display: flex; flex-direction: column; justify-content: center;">
                    <div style="background: rgba(156, 39, 176, 0.05); border-left: 4px solid #9c27b0; padding: 12px; border-radius: 0 8px 8px 0;">
                        <span style="font-size: 0.8rem; font-weight: bold; color: #9c27b0; text-transform: uppercase;">Astuce du jour</span>
                        <p style="color: var(--dark); font-size: 0.9rem; line-height: 1.4; margin-top: 5px;">
                            "Pour vos diagrammes circulaires, limitez-vous à 5 catégories majeures. Au-delà, regroupez les données secondaires sous l'étiquette 'Autres' pour optimiser la lisibilité immédiate."
                        </p>
                    </div>
                </div>
            </div>

        </div>

        <div class="header" style="margin-bottom: 20px;">
            <h2>Mes graphiques récents</h2>
        </div>

        <div class="graphs-grid" id="graphsGrid">
            <!-- Les cartes de graphes s'insèrent dynamiquement ici -->
        </div>

    </div>

    <script>
        // --- LOGIQUE DU SLIDER D'ACTUALITÉS ---
        let slideIndex = 0;
        const slides = document.getElementsByClassName("news-slide");
        const dots = document.getElementsByClassName("slide-dot");

        function showSlides() {
            for (let i = 0; i < slides.length; i++) {
                slides[i].style.display = "none";
                dots[i].style.background = "#ccc";
            }
            slideIndex++;
            if (slideIndex > slides.length) { slideIndex = 1; }
            slides[slideIndex - 1].style.display = "block";
            dots[slideIndex - 1].style.background = "var(--primary)";
            setTimeout(showSlides, 6000);
        }
        
        function currentSlide(index) {
            slideIndex = index;
            for (let i = 0; i < slides.length; i++) {
                slides[i].style.display = "none";
                dots[i].style.background = "#ccc";
            }
            slides[slideIndex].style.display = "block";
            dots[slideIndex].style.background = "var(--primary)";
        }
        
        if(slides.length > 0) { showSlides(); }

        // --- LOGIQUE CHARGEMENT DYNAMIQUE DES GRAPHES ---
        async function loadGraphs() {
            try {
                const response = await fetch('get_graphes.php');
                const data = await response.json();

                const grid = document.getElementById('graphsGrid');
                grid.innerHTML = '';

                if(!data.graphes || data.graphes.length === 0) {
                    grid.innerHTML = `<div style="grid-column: span 3; text-align: center; color: var(--gray); padding: 40px;">Aucun graphique disponible pour le moment.</div>`;
                    return;
                }

                data.graphes.forEach(graph => {
                    const card = document.createElement('div');
                    card.className = 'graph-card';

                    const iconMap = {
                        'bar-chart': 'fa-chart-bar',
                        'line-chart': 'fa-chart-line',
                        'area-chart': 'fa-chart-area',
                        'pie-chart': 'fa-chart-pie'
                    };

                    card.innerHTML = `
                        <div class="graph-card-header">
                            <h3>\${graph.titre}</h3>
                            <p>\${graph.description}</p>
                        </div>
                        <div class="graph-card-image">
                            \${graph.lien_imagegraph
                                ? `<img src="\${cheminVersUrl(graph.lien_imagegraph)}" alt="Graphique" style="width:250px;height:auto;cursor:pointer;" onclick="executerGraphe('\${graph.lien_execution}')" title="Cliquer pour exécuter">`
                                : `<i class="fas \${iconMap[graph.type_graphe] || 'fa-chart-bar'} fa-3x" style="cursor:pointer;" onclick="executerGraphe('\${graph.lien_execution}')" title="Cliquer pour exécuter"></i>`}
                        </div>
                        <div class="graph-card-footer">
                            <button class="btn" onclick="executerGraphe('\${graph.lien_execution}')">Exécuter</button>
                            <button class="btn btn-outline" onclick="window.open('\${graph.lien_donnees}')">Modifier</button>
                            <button class="btn btn-danger" style="background-color: #ff4444;" onclick="supprimerGraphe(\${graph.id})">Supprimer</button>
                        </div>
                    `;
                    grid.appendChild(card);
                });
            } catch (error) {
                console.error("Erreur lors du chargement des graphes :", error);
            }
        }

        function cheminVersUrl(chemin) {
            if (!chemin) return null;
            let url = chemin.replace(/\\/g, '/');
            const idx = url.indexOf('htdocs/');
            if (idx !== -1) {
                url = '/' + url.substring(idx + 'htdocs/'.length);
            }
            return url;
        }

        function executerGraphe(chemin) {
            const url = cheminVersUrl(chemin);
            if (!url) {
                alert("Aucune page n'est associée à ce graphe.");
                return;
            }
            window.open(url, '_blank');
        }

        async function supprimerGraphe(idGraphe) {
            if (confirm("Êtes-vous sûr de vouloir supprimer ce graphe ?")) {
                try {
                    const response = await fetch('supprimer_graphe.php', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/x-www-form-urlencoded',
                        },
                        body: `id=\${idGraphe}`
                    });
                    const result = await response.text();
                    alert(result);
                    loadGraphs();
                } catch (error) {
                    console.error("Erreur lors de la suppression :", error);
                }
            }
        }

        window.addEventListener('DOMContentLoaded', loadGraphs);
    </script>
</body>
</html>