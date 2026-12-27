<?php
header('Content-Type: application/json');

// Configuration du dossier de destination
$target_dir = "uploads/";

// Supprimer les fichiers existants dans le dossier "uploads/"
foreach (glob("$target_dir*.*") as $file) {
    if (is_file($file)) {
        unlink($file);
    }
}

// Vérifier et créer le dossier "uploads/" si nécessaire
if (!file_exists($target_dir)) {
    if (!mkdir($target_dir, 0755, true)) {
        echo json_encode([
            "status" => "error",
            "message" => "Impossible de créer le dossier de destination."
        ]);
        exit;
    }
}

// Vérifier si un fichier a été envoyé
if (!isset($_FILES["fichier"]) || $_FILES["fichier"]["error"] !== UPLOAD_ERR_OK) {
    echo json_encode([
        "status" => "error",
        "message" => "Aucun fichier n'a été sélectionné ou une erreur est survenue lors de l'upload."
    ]);
    exit;
}

// Extensions autorisées
$allowedExtensions = ['csv', 'xlsx', 'xls'];
$fileExtension = strtolower(pathinfo($_FILES["fichier"]["name"], PATHINFO_EXTENSION));

// Vérifier l'extension du fichier
if (!in_array($fileExtension, $allowedExtensions)) {
    echo json_encode([
        "status" => "error",
        "message" => "Seuls les fichiers CSV, XLSX et XLS sont autorisés."
    ]);
    exit;
}

// Vérifier la taille du fichier (limite à 10 Mo)
if ($_FILES["fichier"]["size"] > 10 * 1024 * 1024) {
    echo json_encode([
        "status" => "error",
        "message" => "La taille du fichier dépasse la limite autorisée de 10 Mo."
    ]);
    exit;
}

// Nettoyer le nom du fichier pour éviter les caractères spéciaux
$fileName = basename($_FILES["fichier"]["name"]);
$cleanFileName = preg_replace('/[^A-Za-z0-9_\-\.]/', '_', $fileName);

// Générer un nom de fichier unique
$uniqueFilename = uniqid() . '_' . $cleanFileName;
$target_file = $target_dir . $uniqueFilename;

// Déplacer le fichier vers le dossier de destination
if (move_uploaded_file($_FILES["fichier"]["tmp_name"], $target_file)) {
    echo json_encode([
        "status" => "success",
        "message" => "Le fichier $fileName a été chargé avec succès.",
        "filename" => $uniqueFilename,
        "filepath" => $target_file
    ]);
} else {
    echo json_encode([
        "status" => "error",
        "message" => "Erreur lors du chargement du fichier."
    ]);
}
?>
