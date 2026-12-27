<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Indicator - Accueil</title>
    <link href="https://fonts.googleapis.com/css2?family=Roboto:wght@300;400;500&display=swap" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css" />
</head>
<body>
    <div class="sidebar">
               <?php include 'menu.php'; ?>
        
    </div>
    
    <div class="main-content">
       <div class="header">
    <h1>Mes graphes</h1>
    <div>
        <button class="btn" id="createGraphBtn" onclick="window.location.href='creer.php?mode=creation'">
            <i class="fas fa-plus"></i> Ajouter un graphe
        </button>
        <button class="btn" onclick="creerDossier()">
            <i class="fas fa-folder-plus"></i> Nouveau dossier
        </button>
    </div>
</div>


         <?php include 'cartes_graphes.php'; ?>

    </div>

</body>
</html>
