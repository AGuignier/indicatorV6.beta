<?php

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/init.php';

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
}

$nomTable = "donnees";

    //4 Traitement IA

   
    // 1. On découpe toute la chaîne par les sauts de ligne
$toutesLesLignes = explode("\n", $donnees);

// 2. On extrait les 2 premières lignes (l'index 0 et l'index 1)
$deuxPremieresLignes = array_slice($toutesLesLignes, 0, 2);
$deuxPremieresLignes = implode("\n", $deuxPremieresLignes);

$questionAPI = "Donne moi une requete SQLite pour faire une table permettant de faire le graphe demandé suivant  : "
          . "graphique souhaité : " . ($question ?? '') .","
          . "entete des données du graphe et premier ligne : " . ($deuxPremieresLignes   ?? '') . ", "
         
          ."instruction :  le nome de la table SQLite sera ".$nomTable.", ne mets que la requete SELECT, le nom des group by et des colone associé doit etre ceux des données graphes ne met pas de saut de ligne, pas de commentaires  "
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

//5 nettoyage réponse
//retrait texte haut
$chaine = $reponseMistral;
$texte = "SELECT";
$position = strpos($chaine, $texte);
$chainehtml2 = substr($chaine, $position);

// retrait texte fin
$ext = strrpos  ($chainehtml2, '```');
$chainehtml3 = substr($chainehtml2,0,$ext);
//retrait saut de ligne : 
//$chainehtml3 = str_replace(["\r", "\n"], ' ', $chainehtml3);

echo($chainehtml3);


    // 6 : Enregistrement du fichier requete.txt
            $cheminFichier = $cheminDossier . "/requete.txt";
            file_put_contents($cheminFichier, "");
            file_put_contents($cheminFichier, $chainehtml3);

   // 7. Creation tableau avec SQLite 

    // 1. Chemin vers votre fichier texte
$fichierTxt = $cheminDossier . "/donnees.txt";;

/* // 2. Création d'une base de données SQLite en mémoire
$db = new PDO('sqlite::memory:');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION); */

// Crée un vrai fichier nommé "ma_base.sqlite" dans le même dossier que votre script
$db = new PDO('sqlite:' . $cheminDossier. '/base.sqlite');
$db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$cheminBase =  $cheminDossier. '/base.sqlite' ;

try {
    // 2. Connexion PDO à votre fichier de base de données local
    $db = new PDO('sqlite:' . $cheminBase);
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base SQLite : " . $e->getMessage());
}


// 2. Fonction pour créer dynamiquement la table à partir des entêtes du fichier
function creerTableDepuisEntetes($handle, $db, $nomTable) {
    // Lecture de la première ligne
    $entetes = fgetcsv($handle, 0, "\t");
    
    if (!$entetes) {
        throw new Exception("Le fichier est vide ou corrompu.");
    }
    
    $colonnesSql = [];
    $colonnesBrutes = [];
    
    foreach ($entetes as $entete) {
        // Nettoyage pour avoir des noms de colonnes SQL propres (ex: "Numéro d'ordre" -> "NumeroDordre")
        $nomPropre = transliterator_transliterate('Any-Latin; Latin-ASCII; [^A-Za-z0-9_] Remove', $entete);
        $nomPropre = preg_replace('/\s+/', '', $nomPropre); // Supprime les espaces restants
        
        if (empty($nomPropre)) {
            $nomPropre = "colonne_" . count($colonnesSql);
        }
        
        $colonnesSql[] = "$nomPropre TEXT";
        $colonnesBrutes[] = $nomPropre;
    }
    
    // Exemple généré : CREATE TABLE Taches (Nom TEXT, NumeroDordre TEXT, Programme TEXT)
    $sqlCreate = "CREATE TABLE IF NOT EXISTS  $nomTable (" . implode(', ', $colonnesSql) . ")";
    $db->exec($sqlCreate);
    
    return $colonnesBrutes;
}

// 3. Lecture et importation du fichier
if (($handle = fopen($fichierTxt, "r")) !== FALSE) {
    
    // Appel de la fonction dynamique
    
    $colonnes = creerTableDepuisEntetes($handle, $db, $nomTable);
    $nbColonnes = count($colonnes);
    
    // Préparation de la requête d'insertion dynamique : INSERT INTO Taches (...) VALUES (?, ?, ...)
    $pointsInterrogation = implode(', ', array_fill(0, $nbColonnes, '?'));
    $listeColonnes = implode(', ', $colonnes);
    $stmt = $db->prepare("INSERT INTO $nomTable ($listeColonnes) VALUES ($pointsInterrogation)");
    
    $db->beginTransaction();
    
    // Lecture du reste des lignes (les données)
    while (($row = fgetcsv($handle, 0, "\t")) !== FALSE) {
        // On aligne les données sur le nombre de colonnes attendu
        if (count($row) < $nbColonnes) {
            $row = array_pad($row, $nbColonnes, '');
        } elseif (count($row) > $nbColonnes) {
            $row = array_slice($row, 0, $nbColonnes);
        }
        
        $stmt->execute($row);
    }
    
    $db->commit();
    fclose($handle);
}

// 4. Exécution de votre requête SELECT
// Note : Le nom de la colonne a été nettoyé en "Programme" (sans accent s'il y en avait)
$query = $chainehtml3;

$resultats = $db->query($query)->fetchAll(PDO::FETCH_ASSOC);

// 5. Nettoyage : On supprime la table 'resultat' si elle existe déjà (évite les erreurs au rechargement)
$db->exec("DROP TABLE IF EXISTS resultat");

// 3. Création de la table 'resultat' et insertion des données en UNE SEULE commande SQL

// SQLite permet de créer une table directement à partir de la structure et des données d'un SELECT
$db->exec("CREATE TABLE resultat AS $query");

echo "La table 'resultat' a été créée et les données ont été insérées avec succès !<br>";


// 5 donnes au format txt


// Définition du nom du fichier de sortie
$nomFichierTxt = $cheminDossier . '/export_resultats.txt';

// Ouverture du fichier en mode écriture ('w')
$fp = fopen($nomFichierTxt, 'w');

if ($fp === false) {
    throw new Exception("Impossible de créer le fichier texte.");
}

//  Extraction et écriture de la première ligne (les entêtes de colonnes)
// Utile pour savoir à quoi correspondent les colonnes dans le fichier texte
$donnees = $db->query("SELECT * FROM resultat");
$premiereLigne = $donnees->fetch(PDO::FETCH_ASSOC);

if ($premiereLigne) {
    // Écrit les clés du tableau (ex: Programme, NombreDeTaches) séparées par des tabulations (\t)
    fputcsv($fp, array_keys($premiereLigne), "\t");
    
    // Écrit la valeur de cette première ligne de données
    fputcsv($fp, $premiereLigne, "\t");
    
    // 5. Boucle pour écrire le reste des lignes
    while ($ligne = $donnees->fetch(PDO::FETCH_ASSOC)) {
        fputcsv($fp, $ligne, "\t");
    }
}

echo "fichier crée"; 

// 6. Fermeture du pointeur de fichier

fclose($fp);





  // =========================================================================
           // FIN : Stockage des variables en SESSION pour les transmettre 
            // =========================================================================
            $_SESSION['dernier_graphe'] = [
                'id'             => $idGraphe,
                'titre'          => $titre,
                'question'       => $question,
                'donnees'       => $donnees,
                'chemin_dossier' => $cheminDossier,
                'chemin_fichier' => $cheminFichier
            ];

                     
            header("Location: ConstruireGraphe2.php" );
            echo "depart vers IA";
            exit; 
 
    ?>