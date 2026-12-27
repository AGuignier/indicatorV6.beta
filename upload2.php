

<?php
$target_dir = "uploads2/";

// Supprimer tous les fichiers existants dans le dossier "uploads/"
array_map('unlink', glob("$target_dir*.*"));

// Vérifier que le dossier "uploads/" existe, sinon le créer
if (!file_exists($target_dir)) {
    mkdir($target_dir, 0777, true);
}

// Vérifier l'extension du fichier
$allowedExtensions = ['csv'];
$fileExtension = strtolower(pathinfo($_FILES["fichier"]["name"], PATHINFO_EXTENSION));

if (!in_array($fileExtension, $allowedExtensions)) {
    die("Seuls les fichiers CSV sont autorisés.");
}

// Construire le chemin du fichier avec un nom unique
$target_file = $target_dir . uniqid() . '_' . basename($_FILES["fichier"]["name"]);

if (move_uploaded_file($_FILES["fichier"]["tmp_name"], $target_file)) {
    echo "Le fichier " . htmlspecialchars(basename($_FILES["fichier"]["name"])) . " a été chargé avec succès.";
} else {
    echo "Erreur lors du chargement du fichier.";
}
?>
