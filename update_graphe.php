<?php
header('Content-Type: application/json');

// Connexion à la base de données
$host = 'localhost';
$dbname = 'indicator';
$username = 'indicator';
$password = 'indicator1';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer les données envoyées
    $id = $_POST['id'] ?? null;
    $field = $_POST['field'] ?? null;
    $value = $_POST['value'] ?? null;

    if (!$id || !$field) {
        echo json_encode(['success' => false, 'message' => 'ID ou champ non spécifié.']);
        exit;
    }

    // Mettre à jour le champ spécifié dans la table `graphes`
    $stmt = $pdo->prepare("UPDATE graphes SET $field = ? WHERE id = ?");
    $stmt->execute([$value, $id]);

    echo json_encode(['success' => true, 'message' => 'Mise à jour réussie.']);
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => $e->getMessage()]);
}
?>
