<?php

require_once __DIR__ . '/init.php';


// récupération des donnees
$donnees = ($_POST['data'] ?? '');
$typegraphe= ($_POST['question'] ?? '');

// Execution du graphe
$question = "Donne moi une page de code html et js au format .html  pour le besoin d'édition de graphe suivant : "
          . "données du graphe : " . ($_POST['data'] ?? '') . ", "
          
          . "graphique souhaité : " . ($_POST['question'] ?? '') .","
         
          ."instruction :  Réponds uniquement avec les données brutes. Pas de phrases d'introduction, pas d'explications, pas de blocs de code markdown (```), sans la liste des données,  avec un bouton telecharger pour telecharger le graphe au format image  "
         ;


 
// Données à envoyer à l'API
$data = [
    "model" => "mistral-tiny", // Exemple de modèle, à adapter
    "messages" => [
        ["role" => "user", "content" => $question]
    ],
   /*  "max_tokens" => 4000,
    "temperature" => 0.2 */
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

$chainehtml3;


<button  onclick="location.reload()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Refaire
</button>
<button  onclick="enregistrer()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Enregistrer
</button>
<button  onclick="window.history.back()" style="margin-top: 20px; padding: 10px 20px; background-color: #007BFF; color: white; border: none; border-radius: 5px; cursor: pointer;">
    Retour
</button>


  <script>

function enregistrer() {
    let titre = prompt("Nom du graphe :");
    let description = prompt("Description :");
    if (!titre || titre.trim() === "") {
        alert("Aucun nom saisi. Annulation.");
        return;
    }

    let html = document.documentElement.outerHTML;
    let dataEl = document.getElementById('donnees') || document.getElementById('data');
    let data = dataEl ? (dataEl.value !== undefined ? dataEl.value : dataEl.textContent) : '';
    let image = '';
    let canvas = document.querySelector('canvas');
    if (canvas) {
        try {
            image = canvas.toDataURL('image/png');
        } catch (e) {
            image = '';
        }
    }

    let params = new URLSearchParams();
    params.append('titre', titre.trim());
    params.append('description', description || '');
    params.append('data', data || '');
    params.append('html', html);
    params.append('image', image);

    fetch('save_graph_resources.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
        body: params.toString()
    })
    .then(async response => {
        let result = await response.json();
        if (!response.ok || !result.success) {
            throw new Error(result.error || 'Erreur sauvegarde');
        }
        alert('Graphe enregistré : ' + result.id);
        window.location.href = 'mesgraphes.php';
    })
    .catch(error => alert('Erreur lors de l’enregistrement : ' + error.message));
}
</script>




HTML;

echo ($contenuHtml);


?>
