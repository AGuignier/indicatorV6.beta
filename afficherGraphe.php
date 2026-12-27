<?php
// récupération des donnees

// 1. On démarre la session pour pouvoir lire les données
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

// 2. On vérifie si les données du graphe existent en session
if (isset($_SESSION['dernier_graphe'])) {
    
    // 3. On extrait chaque variable du tableau de session
    $idGraphe      = $_SESSION['dernier_graphe']['id'];
    $titre         = $_SESSION['dernier_graphe']['titre'];
    $question      = $_SESSION['dernier_graphe']['question'];
    $donnees       = $_SESSION['dernier_graphe']['donnees'];
    $cheminDossier = $_SESSION['dernier_graphe']['chemin_dossier'];
    $cheminFichier = $_SESSION['dernier_graphe']['chemin_fichier'];

    // Optionnel : On peut vider la session si on ne veut pas que les données 
    // restent stockées indéfiniment lors des futurs rafraîchissements de page
    // unset($_SESSION['dernier_graphe']);

} else {
    // Si l'utilisateur arrive ici sans être passé par le formulaire
    echo "Aucune donnée de graphe trouvée.";
    exit;
}
?>

<html lang="fr">
<head></head>
<body>

<div class="zone-graphe">
    <?php 
    
    if (file_exists($cheminFichier)) {
        include $cheminFichier; 
    }
    ?>
</div>

<button  onclick="location.reload()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Refaire
</button>
<button  onclick="enregistrer()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Enregistrer
</button>
<button  onclick="window.history.back()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Retour Creation
</button>
<button  onclick="window.open('mesgraphes.php','_self')" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Mes graphes
</button>

  <script>

function enregistrer() {
    // Demander le nom de l'utilisateur et la description
    let nomUtilisateur = prompt("Veuillez entrer le nom :");
    let description = prompt("Description :");

    if (!nomUtilisateur || nomUtilisateur.trim() === "") {
        alert("Aucun nom saisi. Annulation.");
        return;
    }

    // Récupérer les données nécessaires
    let contenuPage = document.documentElement.outerHTML;
    
    
    // Préparer les données pour l'envoi
    let paramsPage = new URLSearchParams();
    paramsPage.append('nomfichier', nomUtilisateur.trim());
    paramsPage.append('contenu', contenuPage);

    
    let paramsBase = new URLSearchParams();
    paramsBase.append('nomUtilisateur', nomUtilisateur.trim());
    paramsBase.append('description', description);


     paramsBase.append('data', document.getElementById("donnees"));
    paramsBase.append('typeGraphe', 'type de graphe demandé"');
 
    
    // Envoyer le contenu HTML à enregistrer_page.php
    fetch('enregistrer_page.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: paramsPage.toString()
    })
    .then(response => response.text())
    .then(resultat => {
        console.log("Réponse de enregistrer_page.php :", resultat);
    })
    .catch(error => {
        console.error('Erreur lors de l\'envoi à enregistrer_page.php:', error);
    });

    // Envoyer les données du graphe à enregistrer_base.php
    fetch('enregistrer_base.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: paramsBase.toString()
    })
    .then(response => response.text())
    .then(resultat => {
        alert(resultat);
    })
    .catch(error => {
        console.error('Erreur lors de l\'envoi à enregistrer_base.php:', error);
    }); 
}
</script>


</body>
