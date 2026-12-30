<?php
session_start();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/storage.php';

header('Content-Type: application/json; charset=utf-8');

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['error' => 'Méthode POST requise.']);
    exit;
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$graphId = (int)($_POST['id'] ?? 0);

if ($userId <= 0 || $graphId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'Paramètres manquants.']);
    exit;
}

try {
    $pdo = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );

    $stmt = $pdo->prepare('SELECT utilisateur, lien_execution FROM graphes WHERE id = ?');
    $stmt->execute([$graphId]);
    $graph = $stmt->fetch();

    if (!$graph) {
        http_response_code(404);
        echo json_encode(['error' => 'Graphe introuvable.']);
        exit;
    }
    if ((int)$graph['utilisateur'] !== $userId) {
        http_response_code(403);
        echo json_encode(['error' => 'Non autorisé.']);
        exit;
    }
    if (!empty($graph['lien_execution'])) {
        http_response_code(409);
        echo json_encode(['error' => 'Ce graphe est déjà enregistré.']);
        exit;
    }

    $dir = graphStorageDir($userId, $graphId);
    if (is_dir($dir)) {
        foreach (glob($dir . '/*') ?: [] as $file) {
            if (is_file($file)) {
                unlink($file);
            }
        }
        rmdir($dir);
    }

    $delete = $pdo->prepare('DELETE FROM graphes WHERE id = ? AND utilisateur = ?');
    $delete->execute([$graphId, $userId]);

    echo json_encode(['success' => true]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la suppression : ' . $e->getMessage()]);
}
