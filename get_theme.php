<?php
// get_theme.php
header('Content-Type: application/json; charset=utf-8');

// Désactiver l'affichage direct pour éviter de corrompre le JSON en cas de warning
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'db_connect.php';

// Vérification de la connexion
if (!isset($conn) || !($conn instanceof mysqli)) {
    echo json_encode(['success' => false, 'error' => "La variable de connexion \$conn est introuvable ou invalide."]);
    exit;
}

if (!isset($_GET['id']) || empty($_GET['id'])) {
    echo json_encode(['success' => false, 'error' => "ID du thème manquant."]);
    exit;
}

$id = intval($_GET['id']);

$sql = "SELECT * FROM themes WHERE id = ?";
$stmt = $conn->prepare($sql);

if (!$stmt) {
    echo json_encode(['success' => false, 'error' => "Erreur de préparation : " . $conn->error]);
    exit;
}

$stmt->bind_param("i", $id);
$stmt->execute();
$result = $stmt->get_result();
$theme = $result->fetch_assoc();

if ($theme) {
    echo json_encode(['success' => true, 'theme' => $theme]);
} else {
    echo json_encode(['success' => false, 'error' => "Thème introuvable."]);
}

$stmt->close();
$conn->close();
?>
