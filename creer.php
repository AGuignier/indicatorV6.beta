<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indicator - Créer un graphe</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css" />
    <style>
        .form-card {
            background: white;
            border-radius: 8px;
            box-shadow: 0 2px 10px rgba(0, 0, 0, 0.1);
            padding: 25px;
            max-width: 1000px;
        }

        .form-card h2 {
            color: var(--dark);
            font-size: 1.25rem;
            font-weight: 500;
            margin: 22px 0 12px;
        }

        .form-card h2:first-child {
            margin-top: 0;
        }

        .form-group {
            margin-bottom: 20px;
        }

        .form-group label {
            display: block;
            margin-bottom: 8px;
            font-weight: 500;
            color: var(--dark);
        }

        .form-group textarea {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: 5px;
            font: inherit;
            resize: vertical;
        }

        .file-inline {
            display: flex;
            align-items: center;
            gap: 10px;
            margin-top: 8px;
        }

        .file-inline-text {
            font-size: 0.85rem;
            color: var(--gray);
        }

        .file-inline-btn {
            padding: 6px 12px;
            font-size: 0.85rem;
        }

        .file-input {
            position: absolute;
            width: 1px;
            height: 1px;
            padding: 0;
            margin: -1px;
            overflow: hidden;
            clip: rect(0, 0, 0, 0);
            border: 0;
        }
    </style>
</head>
<body>
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>

    <div class="main-content">
        <div class="header">
            <h1>Créer un graphe</h1>
        </div>

        <div class="form-card">
            <form action="mistral2.php" method="post">
                <h2>Coller votre jeu de données</h2>
                <div class="form-group">
                    <label for="data">Donnée :</label>
                    <textarea id="data" name="data" rows="10">Nom	Numéro d'ordre	Programme
action 1	APIA-1	010Z – Autres actions qualité
Action 2	APIA-9	0101 - Actions suite à revues et audits
Action 22	APIA-17	010Z – Autres actions qualité
action 34	APIA-2	0105 - Actions suite à controles qualité
Action correctiv 23	APIA-1	0105 - Actions suite à controles qualité
Action NC	APIA-2	
Action NC1 	APIA-5	0105 - Actions suite à controles qualité
Action suite à NC xxx	APIA-4	0102 - Actions suite à non-conformités
Action suite revue de processus	APIA-6	0101 - Actions suite à revues et audits
Actions NC terminé	APIA-16	
Actkon mise à la terre equipement 1	APIA-7	0204 - Actions suite à contrôles réglementaires
Controle températures entrepot	APIA-4	0201 - Actions du document Unique
ecart 1 : mettre à la terre l'équipement xx	APIA-3	0204 - Actions suite à contrôles réglementaires
Formation à refaire	APIA-5	0202 - Actions suite à accidents/ événements/ situations dangereuses
machine de cerclage	APIA-6	0304 - Actions suite à contrôle réglementaire</textarea>
                    <div class="file-inline">
                        <span class="file-inline-text">ou charger fichier</span>
                        <label for="data_file" class="btn file-inline-btn">Charger fichier</label>
                        <input type="file" id="data_file" class="file-input" accept=".txt,.csv,.tsv,.tab,.json,.md">
                    </div>
                </div>

                <h2>Quel graphe souhaitez-vous ?</h2>
                <div class="form-group">
                    <label for="question">Description de mon graphe :</label>
                    <textarea id="question" name="question" rows="4" required>Donne moi un histogramme avec le nombre de taches par programme</textarea>
                </div>

                <input type="submit" class="btn" value="Envoyer">
            </form>
        </div>
    </div>

    <script>
        const dataFileInput = document.getElementById('data_file');

        dataFileInput.addEventListener('change', function () {
            const file = this.files && this.files[0];
            if (!file) {
                return;
            }

            const reader = new FileReader();
            reader.onload = function (event) {
                document.getElementById('data').value = event.target.result;
                dataFileInput.value = '';
            };
            reader.onerror = function () {
                alert('Impossible de lire ce fichier.');
                dataFileInput.value = '';
            };
            reader.readAsText(file, 'UTF-8');
        });
    </script>
</body>
</html>
