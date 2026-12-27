<?php

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/init.php';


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

// Prompt pour IA
$questionAPI = "Donne moi une page de code html et js au format .html  pour le besoin d'édition de graphe suivant : "
          . "données du graphe : " . ($donnees   ?? '') . ", "
          
          . "graphique souhaité : " . ($question ?? '') .","
         
          ."instruction :  hauteur minimale du graphe : 600 px soit 80 % d'une hauteur d'écran PC standard; ns warning, sans la liste des données à la fin ou de commentaire  "
         ;


 
// Données à envoyer à l'API
$data = [
    "model" => "mistral-tiny", // Exemple de modèle, à adapter
    "messages" => [
        ["role" => "user", "content" => $questionAPI]
    ]
];

// Initialise la requête cURL
$ch = curl_init($apiUrl);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch, CURLOPT_POST, true);
curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode($data));
curl_setopt($ch, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $apiKey"
]);

// Exécute la requête
$response = curl_exec($ch);

// Ferme la session cURL
curl_close($ch);

// Décode la réponse JSON
$result = json_decode($response, true);

// Récupère la réponse de Mistral
$reponseMistral = $result['choices'][0]['message']['content'] ?? "Désolé, je n'ai pas pu obtenir de réponse.";

//retrait texte haut
$chaine = $reponseMistral;
$texte = "html";
$position = strpos($chaine, $texte);
$chainehtml2 = substr($chaine, $position+4);



// retrait texte fin
$ext = strrpos  ($chainehtml2, '```');
$chainehtml3 = substr($chainehtml2,0,$ext);


// Contenu HTML à écrire dans le fichier


$contenuHtml = 
<<<HTML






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




HTML;

echo ($contenuHtml);


?>
