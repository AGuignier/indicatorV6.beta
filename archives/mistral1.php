<?php
// Récupère la question envoyée depuis le formulaire
$question = $_POST['question'] ?? '';

// URL de l'API Mistral (à remplacer par l'URL réelle)
$apiUrl = "https://api.mistral.ai/v1/chat/completions"; // Exemple, à adapter

// Clé API (à remplacer par ta clé réelle)
$apiKey = "WVIb6E871nuzAuztCg9YgKyQBlyANgWq";

// Données à envoyer à l'API
$data = [
    "model" => "mistral-tiny", // Exemple de modèle, à adapter
    "messages" => [
        ["role" => "user", "content" => $question]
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
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Réponse de Mistral</title>
</head>
<body>
    <h1>Réponse de Mistral</h1>
    <p><strong>Votre question :</strong> <?php echo htmlspecialchars($question); ?></p>
    <p><strong>Réponse :</strong> <?php echo nl2br(htmlspecialchars($reponseMistral)); ?></p>
    <a href="index.html">Poser une autre question</a>
</body>
</html>
