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
$chainehtml3
HTML;


// 2. Définition du nom du fichier final (ex: index.html ou graphe.html)
$nomFichierFinal = 'graphe'.  $idGraphe  .'.html';

// 3. Construction du chemin complet sur le serveur
// On s'assure d'ajouter un slash '/' entre le dossier et le fichier si nécessaire
$cheminGraphe = rtrim($cheminDossier, '/') . '/' . $nomFichierFinal;

// 4. Sécurité : On vérifie que le dossier existe bien, sinon on le crée
if (!is_dir($cheminDossier)) {
    mkdir($cheminDossier, 0755, true);
}

// 5. Enregistrement du fichier sur le serveur
if (file_put_contents($cheminGraphe, $contenuHtml) !== false) {
    // Le fichier a été correctement écrit
    $_SESSION['dernier_graphe']['chemin_fichier_html'] = $cheminGraphe;
    echo("fichier enregsitré");
} else {
    // Erreur d'écriture (problème de droits/permissions sur le dossier)
    die("Erreur : Impossible d'écrire le fichier HTML dans le dossier " . $cheminDossier);
}

// =========================================================================
            // FIN : Stockage des variables en SESSION pour les transmettre à mistral2.php
            // =========================================================================
            $_SESSION['dernier_graphe'] = [
                'id'             => $idGraphe,
                'titre'          => $titre,
                'question'       => $question_saisie,
                'donnees'        => $donnees_saisies,
                'chemin_dossier' => $cheminDossier,
                'chemin_fichier' => $cheminGraphe
            ];

            // Redirection immédiate vers mistral2.php
            header("Location: mistral4.php");
?>
