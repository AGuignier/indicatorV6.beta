<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Analyse de fichier Excel</title>
    <style>
        :root {
            --primary-color: #3498db;
            --secondary-color: #2ecc71;
            --background-color: #f9f9f9;
            --card-color: #ffffff;
            --text-color: #333333;
            --border-radius: 10px;
            --box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }

        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background-color: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 20px;
            margin: 0;
        }

        h1 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 30px;
        }

        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 20px;
        }

        .card {
            background-color: var(--card-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 25px;
        }

        .card h2 {
            color: var(--primary-color);
            margin-top: 0;
            margin-bottom: 20px;
        }

        .form-group {
            margin-bottom: 20px;
        }

        label {
            display: block;
            margin-bottom: 8px;
            font-weight: 600;
        }

        input[type="file"],
        textarea,
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font-size: 16px;
        }

        textarea {
            resize: vertical;
            min-height: 100px;
        }

        input[type="submit"] {
            background-color: var(--primary-color);
            color: white;
            border: none;
            cursor: pointer;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        input[type="submit"]:hover {
            background-color: #2980b9;
        }

        .csv-card input[type="submit"] {
            background-color: var(--secondary-color);
        }

        .csv-card input[type="submit"]:hover {
            background-color: #27ae60;
        }

        .question-card input[type="submit"] {
            background-color: var(--secondary-color);
        }

        #resultat {
            width: 100%;
            padding: 15px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            min-height: 150px;
            background-color: var(--card-color);
            box-shadow: var(--box-shadow);
            margin-top: 20px;
        }

        .back-button {
            display: inline-block;
            background-color: #95a5a6;
            color: white;
            padding: 10px 20px;
            text-decoration: none;
            border-radius: var(--border-radius);
            margin-bottom: 20px;
            font-weight: 600;
            transition: background-color 0.3s;
        }

        .back-button:hover {
            background-color: #7f8c8d;
        }
    </style>
</head>
<body>
    <div class="container">
        <a href="#" class="back-button" onclick="window.scrollTo({top: 0, behavior: 'smooth'}); return false;">Retour en haut</a>
        <h1>Outil d'Analyse de Données</h1>

        <div class="card">
            <h2>Charger un fichier Excel</h2>
            <form action="upload.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="fichier-excel">Sélectionnez un fichier Excel :</label>
                    <input type="file" id="fichier-excel" name="fichier" accept=".xlsx, .xls" required>
                </div>
                <input type="submit" value="Charger le fichier">
            </form>
        </div>

        <div class="card csv-card">
            <h2>Charger un fichier CSV</h2>
            <form action="upload2.php" method="post" enctype="multipart/form-data">
                <div class="form-group">
                    <label for="fichier-csv">Sélectionnez un fichier CSV :</label>
                    <input type="file" id="fichier-csv" name="fichier" accept=".csv" required>
                </div>
                <input type="submit" value="Charger le fichier">
            </form>
        </div>

        <div class="card question-card">
            <h2>Poser une question sur les données</h2>
            <form action="mistral1.php" method="post">
                <div class="form-group">
                    <label for="question">Quel indicateur souhaitez-vous ? (ex: nombre de tâches par programme) :</label>
                    <textarea id="question" name="question" rows="4" required></textarea>
                </div>
                <input type="submit" value="Envoyer">
            </form>
        </div>

        <div class="card">
            <h2>Résultats</h2>
            <textarea id="resultat" readonly></textarea>
        </div>
    </div>

    <script>
        function afficherResultat() {
            var xhr = new XMLHttpRequest();
            xhr.open("GET", "afficher_donnees.php", true);
            xhr.onload = function() {
                if (xhr.status === 200) {
                    document.getElementById("resultat").value = xhr.responseText;
                } else {
                    alert("Erreur lors de la récupération des données.");
                }
            };
            xhr.send();
        }
    </script>
</body>
</html>
