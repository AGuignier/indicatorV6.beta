<?php

// requete

// URL de l'API Mistral (à remplacer par l'URL réelle)
$apiUrl = "https://api.mistral.ai/v1/chat/completions"; // Exemple, à adapter

// Clé API (à remplacer par ta clé réelle)
$apiKey = "WVIb6E871nuzAuztCg9YgKyQBlyANgWq";


//question 1a sur la requette

$question1 = "Donne moi la requete Mysql pour réponde au besoins suivant   : "
          . "colonnes : " . ($_POST['colonnes'] ?? '') . ", "
           . "requete : " . ($_POST['requete'] ?? '') . ", "
        
       
         ;
 
// Données à envoyer à l'API
$data1 = [
    "model" => "mistral-tiny", // Exemple de modèle, à adapter
    "messages" => [
        ["role" => "user", "content" => $question1]
    ]
];

// Initialise la requête cURL
$ch1 = curl_init($apiUrl);
curl_setopt($ch1, CURLOPT_RETURNTRANSFER, true);
curl_setopt($ch1, CURLOPT_POST, true);
curl_setopt($ch1, CURLOPT_POSTFIELDS, json_encode($data1));
curl_setopt($ch1, CURLOPT_HTTPHEADER, [
    "Content-Type: application/json",
    "Authorization: Bearer $apiKey"
]);

// Exécute la requête
$response1 = curl_exec($ch1);

// Ferme la session cURL
curl_close($ch1);

// Décode la réponse JSON
$result1 = json_decode($response1, true);

// Récupère la réponse de Mistral
$reponseMistral1 = $result1['choices'][0]['message']['content'] ?? "Désolé, je n'ai pas pu obtenir de réponse.";

// Contenu HTML à écrire dans le fichier


// Expression régulière pour extraire le texte entre ```

preg_match_all('/```(.*?)```/s', $reponseMistral1, $extraits);

foreach ($extraits[1] as $index => $extrait) {
    echo "Extrait " . ($index + 1) . " :\n";
    echo trim($extrait) . "\n\n";
}


$contenuHtml = $extraits[0];

file_put_contents('requete.txt', $extraits[0]);

echo $contenuHtml;


?>