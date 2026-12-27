<?php


// URL de l'API Mistral (à remplacer par l'URL réelle)
$apiUrl = "https://api.mistral.ai/v1/chat/completions"; // Exemple, à adapter

// Clé API (à remplacer par ta clé réelle)
$apiKey = "WVIb6E871nuzAuztCg9YgKyQBlyANgWq";



// Execution du graphe
$question = "Donne moi une page de code html et js au format .html  pour le besoin d'édition de graphe suivant : "
          . "données du graphe : " . ($_POST['data'] ?? '') . ", "
          
          . "graphique souhaité : " . ($_POST['question'] ?? '') .","
         
          ."sans la liste des données, avec un bouton pour imprimer le graphe et le titre, avec un bouton copier le graphe au format image"
         ;


 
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

//retrait texte haut
$chaine = $reponseMistral;
$texte = "html";
$position = strpos($chaine, $texte);
$chainehtml2 = substr($chaine, $position+4);



// retrait texte fin
$ext = strrpos  ($chainehtml2, '`');
$chainehtml3 = substr($chainehtml2,0,$ext);


// Contenu HTML à écrire dans le fichier


$contenuHtml = 
<<<HTML


$chainehtml3;


<button  onclick="enregistrer()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Enregistrer
</button>
<button  onclick="location.reload()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Refaire
</button>
<button  onclick="window.history.back()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Retour
</button>



<script>

 function enregistrer() {
       
    
// Demander le nom de l'utilisateur
let nomUtilisateur = prompt("Veuillez entrer le nom :");

if (nomUtilisateur && nomUtilisateur.trim() !== "") {
    // Récupérer le contenu HTML de la page
    let c = document.documentElement.outerHTML;

    // Envoyer le contenu au serveur via une requête POST
    fetch('enregistrer_page.php', {
        method: 'POST',
        headers: {
            'Content-Type': 'application/x-www-form-urlencoded',
        },
        body: `nomfichier=$(nomUtilisateur.trim())&contenu=$(contenuPage)`
    })
    .then(response => response.text())
    .then(resultat => {
        alert(resultat);
    })
    .catch(error => {
        console.error('Erreur:', error);                                                                                                                                
    });
} else {
    alert("Aucun nom saisi. Annulation.");
}
}
</script>

HTML;

echo ($contenuHtml);


?>
