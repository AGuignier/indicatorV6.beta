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
$titre = trim((string)($_POST['titre'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$image = (string)($_POST['image'] ?? '');

if ($userId <= 0 || $graphId <= 0 || $titre === '') {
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

    $stmt = $pdo->prepare('SELECT utilisateur FROM graphes WHERE id = ?');
    $stmt->execute([$graphId]);
    $graph = $stmt->fetch();
    if (!$graph || (int)$graph['utilisateur'] !== $userId) {
        http_response_code(403);
        echo json_encode(['error' => 'Graphe introuvable ou non autorisé.']);
        exit;
    }

    $dir = graphStorageDir($userId, $graphId);
    $htmlPath = $dir . '/graphe.html';
    $csvPath = $dir . '/donnees.csv';
    if (!file_exists($htmlPath) || !file_exists($csvPath)) {
        http_response_code(400);
        echo json_encode(['error' => 'Fichiers brouillon manquants. Recharge la création.']);
        exit;
    }

    $rel = "stockage/utilisateurs/$userId/graphes/$graphId";
    $sets = [
        'titre = :titre',
        'description = :description',
        'lien_execution = :html',
        'lien_donnees = :csv',
    ];
    $params = [
        ':titre' => $titre,
        ':description' => $description,
        ':html' => $rel . '/graphe.html',
        ':csv' => $rel . '/donnees.csv',
        ':id' => $graphId,
    ];

    if ($image !== '') {
        if (!preg_match('/^data:image\/(png|jpeg|webp);base64,/', $image)) {
            http_response_code(400);
            echo json_encode(['error' => 'Format image non supporté.']);
            exit;
        }
        $parts = explode(',', $image, 2);
        $binary = base64_decode($parts[1], true);
        if ($binary === false) {
            http_response_code(400);
            echo json_encode(['error' => 'Image base64 invalide.']);
            exit;
        }
        file_put_contents($dir . '/image.png', $binary);
        $sets[] = 'lien_imagegraph = :image';
        $params[':image'] = $rel . '/image.png';
    }

    $update = $pdo->prepare('UPDATE graphes SET ' . implode(', ', $sets) . ' WHERE id = :id');
    $update->execute($params);

    echo json_encode(['success' => true, 'id' => $graphId]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de l’enregistrement : ' . $e->getMessage()]);
}
