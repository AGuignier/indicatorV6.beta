<?php
// get_themes.php
header('Content-Type: application/json; charset=utf-8');
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'db_connect.php';

if (!isset($conn) || !($conn instanceof mysqli)) {
    echo json_encode(['success' => false, 'error' => "La variable de connexion \$conn est introuvable."]);
    exit;
}

// Sélection de tous les thèmes (ajoute une colonne date_creation si tu l'as en base, sinon retire-la)
$sql = "SELECT id, nom, NOW() as date_creation FROM themes ORDER BY id DESC";
$result = $conn->query($sql);

$themes = [];
if ($result) {
    while ($row = $result->fetch_assoc()) {
        $themes[] = $row;
    }
}

// IMPORTANT : mesthemes.php attend directement le tableau JSON des thèmes
echo json_encode($themes);

$conn->close();
?>
