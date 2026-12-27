<?php
/*
 * Page unique de création/modification d'un graphe.
 *
 * Exemples d'URL :
 *   creer.php?mode=creation
 *   creer.php?mode=modification&id=123
 *
 * À adapter : paramètres de connexion à la base et nom de la clé primaire
 * (ci-dessous, la clé primaire est supposée être `id`).
 */
require_once __DIR__ . '/db_connect.php';

$mode = (($_GET['mode'] ?? 'creation') === 'modification')
    ? 'modification'
    : 'creation';

$id = filter_input(INPUT_GET, 'id', FILTER_VALIDATE_INT);
if ($mode === 'modification' && (!$id || $id < 1)) {
    http_response_code(400);
    exit("Identifiant de graphe manquant ou invalide.");
}

$donnees = '';
$prompt = '';

if ($mode === 'modification') {
    

    try {
        $pdo = new PDO(
            "mysql:host={$servername};dbname={$dbname};charset=utf8mb4",
            $username,
            $password,
            [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            ]
        );

        // On suppose que la clé primaire de mesgraphes s'appelle `id`.
        $stmt = $pdo->prepare(
            'SELECT lien_donnees, prompt FROM graphes WHERE id = :id'
        );
        $stmt->execute(['id' => $id]);
        $graphe = $stmt->fetch();

        if (!$graphe) {
            http_response_code(404);
            exit("Graphe introuvable.");
        }

        $donnees = $graphe['lien_donnees'] ?? '';
        $prompt = $graphe['prompt'] ?? '';
    } catch (PDOException $e) {
        error_log($e->getMessage());
        http_response_code(500);
        exit("Impossible de charger le graphe. Vérifiez la connexion à la base.");
    }
}

function h(string $value): string {
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $mode === 'modification' ? 'Modifier un graphe' : 'Créer un graphe' ?></title>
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
        * { box-sizing: border-box; }
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            background: var(--background-color);
            color: var(--text-color);
            line-height: 1.6;
            padding: 10px;
            margin: 0;
        }
        h1 {
            color: var(--primary-color);
            text-align: center;
            margin-bottom: 20px;
        }
        .container { max-width: 1000px; margin: 0 auto; padding: 20px; }
        .card {
            background: var(--card-color);
            border-radius: var(--border-radius);
            box-shadow: var(--box-shadow);
            padding: 25px;
            margin-bottom: 25px;
        }
        .card h2 { color: var(--primary-color); margin-top: 0; margin-bottom: 20px; }
        .form-group { margin-bottom: 20px; }
        label { display: block; margin-bottom: 8px; font-weight: 600; }
        textarea {
            display: block;
            width: 100%;
            padding: 12px;
            border: 1px solid #ddd;
            border-radius: var(--border-radius);
            font: inherit;
            resize: vertical;
            min-height: 130px;
        }
        input[type="submit"] {
            width: 100%;
            padding: 12px;
            border: none;
            border-radius: var(--border-radius);
            background: var(--primary-color);
            color: white;
            cursor: pointer;
            font-size: 16px;
            font-weight: 600;
        }
        input[type="submit"]:hover { background: #2980b9; }
        .mode { text-align: center; margin: -12px 0 22px; color: #555; }
    </style>
     
</head>
<body>
    <div class="sidebar">
        
         
           <?php include 'menu.php'; ?>
        
               

    </div>
    
<div class="container">
    <h1><?= $mode === 'modification' ? 'Modifier le graphe' : 'Créer un graphe' ?></h1>
    <p class="mode">
      
    </p>

    <div class="card">
        <form action="creertraitement.php" method="post">
            <input type="hidden" name="mode" value="<?= h($mode) ?>">
            <?php if ($mode === 'modification'): ?>
                <input type="hidden" name="id" value="<?= (int) $id ?>">
            <?php endif; ?>

            <h2>Jeu de données</h2>
            <div class="form-group">
                <label for="data" onclick="alert(<?php echo strlen($donnees); ?>)">Données :</label>
                <textarea id="data" name="data" rows="8" required ><?= h($donnees) ?>
 Nom	Numéro d'ordre	Programme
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
machine de cerclage	APIA-6	0304 - Actions suite à contrôle réglementaire
</textarea>
            </div>

            <h2>Quel graphe souhaitez-vous ?</h2>
            <div class="form-group">
                <label for="question">Description de mon graphe :</label>
                <textarea id="question" name="question" rows="4" required><?= h($prompt) ?>
            Donne moi un histogramme avec le nombre de taches par programme</textarea>
            </div>

            <input type="submit" id="monBouton"
                   value="<?= $mode === 'modification' ? 'Enregistrer les modifications' : 'Créer le graphe' ?>">
         

        </form>



    </div>

</div>
</body>
</html>
