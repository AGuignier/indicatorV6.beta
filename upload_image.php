<?php
// Désactiver l'affichage des erreurs PHP
error_reporting(0);
ini_set('display_errors', 0);

// Définir le header JSON
header('Content-Type: application/json');

// Logs pour débogage
error_log("Upload cover image: Début du script");

// Vérifier que la requête est en POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['error' => 'Méthode non autorisée.']);
    exit;
}

// Vérifier que le fichier a été envoyé
if (!isset($_FILES['image'])) {
    error_log("Aucun fichier 'image' dans $_FILES");
    echo json_encode(['error' => 'Aucun fichier envoyé.']);
    exit;
}

$file = $_FILES['image'];

// Vérifier les erreurs d'upload
if ($file['error'] !== UPLOAD_ERR_OK) {
    $errorMessages = [
        UPLOAD_ERR_INI_SIZE => 'Fichier trop grand (dépassement de upload_max_filesize).',
        UPLOAD_ERR_FORM_SIZE => 'Fichier trop grand (dépassement de MAX_FILE_SIZE).',
        UPLOAD_ERR_PARTIAL => 'Fichier partiellement uploadé.',
        UPLOAD_ERR_NO_FILE => 'Aucun fichier uploadé.',
        UPLOAD_ERR_NO_TMP_DIR => 'Dossier temporaire manquant.',
        UPLOAD_ERR_CANT_WRITE => 'Échec de l\'écriture du fichier sur le disque.',
        UPLOAD_ERR_EXTENSION => 'Upload stoppé par une extension PHP.'
    ];
    $errorMessage = $errorMessages[$file['error']] ?? 'Erreur inconnue lors de l\'upload.';
    error_log("Erreur d'upload: " . $errorMessage);
    echo json_encode(['error' => $errorMessage]);
    exit;
}

// Dossier de destination
$uploadDir = 'uploads/covers/';
if (!file_exists($uploadDir)) {
    if (!mkdir($uploadDir, 0777, true)) {
        error_log("Échec de la création du dossier: " . $uploadDir);
        echo json_encode(['error' => 'Impossible de créer le dossier de destination.']);
        exit;
    }
}

if (!is_writable($uploadDir)) {
    error_log("Dossier non accessible en écriture: " . $uploadDir);
    echo json_encode(['error' => 'Dossier non accessible en écriture.']);
    exit;
}

// Générer un nom de fichier unique
$fileExt = strtolower(pathinfo($file['name'], PATHINFO_EXTENSION));
$allowedExtensions = ['jpg', 'jpeg', 'png', 'gif'];
if (!in_array($fileExt, $allowedExtensions)) {
    error_log("Extension non autorisée: " . $fileExt);
    echo json_encode(['error' => 'Type de fichier non autorisé (JPG, PNG, GIF uniquement).']);
    exit;
}

$fileName = uniqid() . '.' . $fileExt;
$destination = $uploadDir . $fileName;

// Déplacer le fichier
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    error_log("Échec du déplacement du fichier vers: " . $destination);
    echo json_encode(['error' => 'Échec du déplacement du fichier.']);
    exit;
}

// ✅ Retourner l'URL de l'image
$imageUrl = '/' . $uploadDir . $fileName;
error_log("Image uploadée avec succès: " . $imageUrl);
echo json_encode([
    'success' => true,
    'imageUrl' => $imageUrl
]);
?>
/*error_reporting(0);
ini_set('display_errors', 0);

// Définir le header JSON AVANT toute sortie
header('Content-Type: application/json');

// Activer les logs d'erreurs (pour débogage)
error_log("Upload cover image: Début du script");

$uploadDir = 'uploads/covers/';
if (!file_exists($uploadDir)) {
    error_log("Dossier introuvable: " . $uploadDir);
    echo json_encode(['error' => 'Dossier de destination introuvable.']);
    exit;
}
if (!is_writable($uploadDir)) {
    error_log("Dossier non accessible en écriture: " . $uploadDir);
    echo json_encode(['error' => 'Dossier non accessible en écriture.']);
    exit;
}


if (!in_array($fileExt, $allowedExtensions)) {
    echo json_encode(['error' => 'Type de fichier non autorisé.']);
    exit;
}

// Vérifier que le fichier a été envoyé
if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    echo json_encode(['error' => 'Aucun fichier valide envoyé.']);
    exit;
}

$file = $_FILES['image'];

error_log("Fichier reçu: " . print_r($_FILES, true));

if (!isset($_FILES['image']) || $_FILES['image']['error'] !== UPLOAD_ERR_OK) {
    error_log("Erreur avec le fichier: " . ($_FILES['image']['error'] ?? 'Aucun fichier'));
    echo json_encode(['error' => 'Aucun fichier valide envoyé.']);
    exit;
}

// Dossier de destination (crée-le si nécessaire)
$uploadDir = 'uploads/covers/';
if (!file_exists($uploadDir)) {
    mkdir($uploadDir, 0777, true);
}

// Générer un nom de fichier unique
$fileExt = pathinfo($file['name'], PATHINFO_EXTENSION);
$fileName = uniqid() . '.' . $fileExt;
$destination = $uploadDir . $fileName;

// Déplacer le fichier uploadé vers le dossier de destination
if (!move_uploaded_file($file['tmp_name'], $destination)) {
    echo json_encode(['error' => 'Échec du déplacement du fichier.']);
    exit;
}

// ✅ Retourner l'URL de l'image
$imageUrl = '/' . $uploadDir . $fileName; // Ex: /uploads/covers/abc123.jpg
echo json_encode([
    'success' => true,
    'imageUrl' => $imageUrl
]);*/
?>