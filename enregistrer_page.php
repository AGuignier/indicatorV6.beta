    <?php
// Récupérer les données envoyées par JavaScript
$nomUtilisateur = $_POST['nomfichier'] ?? '';
$contenuPage = $_POST['contenu'] ?? '';
$donnee=$_POST['contenu'] ?? '';

if (empty($nomUtilisateur) || empty($contenuPage)) {
    die("Erreur : nom ou contenu manquant.");
}

// Dossier de destination (à adapter selon ton serveur)
$dossierDestination = __DIR__ . '/pages_enregistrees/' . $nomUtilisateur;

// Créer le dossier s'il n'existe pas
if (!file_exists($dossierDestination)) {
    mkdir($dossierDestination, 0777, true);
}

// Chemin du fichier
$cheminFichier = $dossierDestination . '/' . $nomUtilisateur . '.html';

// Enregistrer le contenu
if (file_put_contents($cheminFichier, $contenuPage)) {
    echo "Page enregistrée avec succès";
} else {
    echo "Erreur lors de l'enregistrement.";
}


?>
