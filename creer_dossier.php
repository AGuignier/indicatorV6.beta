<?php
session_start();
$userId = $_SESSION['user_id'] ?? 1;

$host = "localhost"; $dbname = "indicator"; $username = "indicator"; $password = "indicator1";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(['error' => 'Connexion impossible']));
}

$nom = trim($_POST['nom'] ?? '');
$parent = (isset($_POST['parent']) && $_POST['parent'] !== '') ? (int)$_POST['parent'] : null;

if ($nom === '') {
    http_response_code(400);
    die(json_encode(['error' => 'Nom de dossier manquant']));
}

$st = $pdo->prepare("INSERT INTO dossiers_graphes (nom_dossier, utilisateur, parent_id) VALUES (?, ?, ?)");
$st->execute([$nom, $userId, $parent]);

header('Content-Type: application/json');
echo json_encode(['success' => true, 'id' => (int)$pdo->lastInsertId()]);
?>