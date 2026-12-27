<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes Présentations - Indictaor</title>
     <link rel="stylesheet" href="styles.css" />
    <style>
        body {
            font-family: Arial, sans-serif;
            margin: 0;
            padding: 0;
            background-color: #f4f4f9;
            display: flex;
        }


        /* Contenu principal */
        .main-content {
            flex: 1;
            padding: 20px;
        }

        /* Header */
        .header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .logo {
            font-size: 24px;
            font-weight: bold;
            color: #2c3e50;
        }

        .add-button {
            background-color: #2196F3;
            color: white;
            border: none;
            padding: 10px 20px;
            border-radius: 5px;
            cursor: pointer;
            font-size: 16px;
            transition: background-color 0.3s;
        }

        .add-button:hover {
            background-color: #0b7dda;
        }

        /* Grille des présentations */
        .presentations-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 20px;
        }

        /* Cartes carrées */
        .presentation-card {
            background-color: white;
            border-radius: 8px;
            box-shadow: 0 4px 8px rgba(0, 0, 0, 0.1);
            padding: 20px;
            aspect-ratio: 1/1;
            display: flex;
            flex-direction: column;
            justify-content: space-between;
        }

        .presentation-card h3 {
            margin-top: 0;
            color: #333;
            font-size: 18px;
        }

        .presentation-card p {
            color: #666;
            font-size: 14px;
            margin-bottom: 15px;
        }

        /* Boutons sur 2 lignes */
        .card-actions {
            display: flex;
            flex-direction: column;
            gap: 10px;
        }

        .action-row {
            display: flex;
            justify-content: space-between;
            gap: 10px;
        }

        .action-button {
            padding: 8px 12px;
            border: none;
            border-radius: 4px;
            cursor: pointer;
            font-size: 14px;
            transition: background-color 0.3s;
            background-color: #2196F3;
            color: white;
            flex: 1;
        }

        .action-button:hover {
            background-color: #0b7dda;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        
          <?php include 'menu.php'; ?>
    </div>
    <div class="main-content">
        <div class="header">
            <div class="logo">Indicator</div>
            <button class="add-button" onclick="window.open('CreerPresentation.php','_self')">Ajouter une présentation</button>
        </div>

        <div class="presentations-grid" id="presentationsGrid">
            <!-- Les cartes seront ajoutées dynamiquement ici -->
        </div>
    </div>

    <script>
        // Charger les présentations au chargement de la page
        document.addEventListener('DOMContentLoaded', function() {
            fetchPresentations();
        });

        // Fonction pour récupérer les présentations depuis le backend
        async function fetchPresentations() {
            try {
                const response = await fetch('get_presentations.php');
                if (!response.ok) {
                    throw new Error('Erreur lors de la récupération des présentations.');
                }
                const presentations = await response.json();
                displayPresentations(presentations);
            } catch (error) {
                console.error('Erreur :', error);
                alert('Erreur lors du chargement des présentations.');
            }
        }

        // Fonction pour afficher les présentations sous forme de cartes
        function displayPresentations(presentations) {
            const presentationsGrid = document.getElementById('presentationsGrid');
            presentationsGrid.innerHTML = ''; // Vider le conteneur

            presentations.forEach(presentation => {
                const card = document.createElement('div');
                card.className = 'presentation-card';
                card.innerHTML = `
                    <div>
                        <h3>${presentation.nom}</h3>
                        <p>Créée le : ${presentation.date_creation}</p>
                    </div>
                    <div class="card-actions">
                        <div class="action-row">
                            <button class="action-button" onclick="exportToPPTX(${presentation.id})">PowerPoint</button>
                            <button class="action-button" onclick="exportToPDF(${presentation.id})">Pdf</button>
                            <button class="action-button" onclick="viewPresentation(${presentation.id})">Modifier</button>
                        </div>
                        <div class="action-row">
                            <button class="action-button">Dupliquer</button>
                            <button class="action-button" onclick="deletePresentation(${presentation.id})">Supprimer</button>
                        </div>
                    </div>
                `;
                presentationsGrid.appendChild(card);
            });
        }

        // Fonction pour ouvrir la page de modification
        function editPresentation(presentationId) {
            // Rediriger vers une page de modification avec l'ID de la présentation
            window.open(`ModifierPresentation.html?presentationId=${presentationId}`, '_self');
        }

       // Fonction pour lancer l'export PowerPoint
        function exportToPPTX(presentationId) {
    if (!presentationId) {
        alert("ID de présentation invalide.");
        return;
    }
    // Ouvre le script d'export dans une nouvelle fenêtre/onglet pour lancer le téléchargement automatique
    window.open(`export_presentation.php?presentationId=${presentationId}`, '_blank');
        }

       function exportToPDF(presentationId) {
    if (!presentationId) {
        alert("ID de présentation invalide.");
        return;
    }
    // Ouvre le script d'export dans une nouvelle fenêtre/onglet pour lancer le téléchargement automatique
    window.open(`export_presentation.php?presentationId=${presentationId}&format=pdf`, '_blank');
        }

        // Fonction pour voir la présentation (à implémenter)
        function viewPresentation(presentationId) {
            
            window.open(`creerpresentation.php?id=${presentationId}`,'_self');
        }



        async function deletePresentation(presentationId) {
            if (!confirm(`Voulez-vous vraiment supprimer la présentation ${presentationId} ?`)) {
                return;
            }

            try {
                const response = await fetch('supprimer_presentation.php', {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                    },
                    body: JSON.stringify({ id: presentationId })
                });

                const responseText = await response.text(); 
                console.log("Réponse brute du serveur:", responseText);

                // ❌ sécurité : vérifier HTTP
                if (!response.ok) {
                    throw new Error("Erreur serveur HTTP");
                }

                // 🔥 parse sécurisé
                let result;
                try {
                    result = JSON.parse(responseText);
                } catch (e) {
                    throw new Error("JSON invalide reçu du serveur");
                }

                if (result.success) {
                    alert("Présentation supprimée !");

                    // 🧹 suppression DOM propre
                    document.querySelector(`[onclick="deletePresentation(${presentationId})"]`)
                        ?.closest(".presentation-card")
                        ?.remove();

                } else {
                    alert(result.message || "Erreur lors de la suppression");
                }

            } catch (error) {
                console.error("Erreur :", error);
                alert("Erreur lors de la suppression");
            }
        }       
    </script>
</body>
</html>