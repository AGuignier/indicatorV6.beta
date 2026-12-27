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
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Session utilisateur requise.']);
    exit;
}

$titre = trim((string)($_POST['titre'] ?? ''));
$description = trim((string)($_POST['description'] ?? ''));
$data = (string)($_POST['data'] ?? '');
$html = (string)($_POST['html'] ?? '');
$image = (string)($_POST['image'] ?? '');

if ($titre === '' || $html === '') {
    http_response_code(400);
    echo json_encode(['error' => 'Les champs titre et html sont obligatoires.']);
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

    $columns = $pdo->query('SHOW COLUMNS FROM graphes')->fetchAll(PDO::FETCH_COLUMN);

    $insert = [
        'titre' => $titre,
        'description' => $description,
        'type_graphe' => 'auto',
    ];
    if (in_array('question', $columns, true)) {
        $insert['question'] = $description;
    }
    if (in_array('utilisateur', $columns, true)) {
        $insert['utilisateur'] = $userId;
    }

    $insertColumns = array_keys($insert);
    $placeholders = array_map(static fn(string $column): string => ':' . $column, $insertColumns);
    $stmt = $pdo->prepare(
        'INSERT INTO graphes (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $placeholders) . ')'
    );
    $stmt->execute($insert);
    $graphId = (int)$pdo->lastInsertId();

    $dir = graphStorageDir($userId, $graphId);
    file_put_contents($dir . '/donnees.csv', $data);
    file_put_contents($dir . '/graphe.html', $html);

    $imageUrl = null;
    if ($image !== '' && preg_match('/^data:image\/(png|jpeg|webp);base64,/', $image)) {
        $parts = explode(',', $image, 2);
        $binary = base64_decode($parts[1], true);
        if ($binary !== false) {
            file_put_contents($dir . '/image.png', $binary);
            $imageUrl = graphStorageUrl($userId, $graphId, 'image.png');
        }
    }

    $htmlUrl = graphStorageUrl($userId, $graphId, 'graphe.html');
    $csvUrl = graphStorageUrl($userId, $graphId, 'donnees.csv');

    $sets = ['lien_execution = :lien_execution', 'lien_donnees = :lien_donnees'];
    $params = [
        ':lien_execution' => $htmlUrl,
        ':lien_donnees' => $csvUrl,
        ':id' => $graphId,
    ];
    if (in_array('lien_imagegraph', $columns, true)) {
        $sets[] = 'lien_imagegraph = :lien_imagegraph';
        $params[':lien_imagegraph'] = $imageUrl;
    }

    $update = $pdo->prepare('UPDATE graphes SET ' . implode(', ', $sets) . ' WHERE id = :id');
    $update->execute($params);

    echo json_encode([
        'success' => true,
        'id' => $graphId,
        'html' => $htmlUrl,
        'csv' => $csvUrl,
        'image' => $imageUrl,
    ]);
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Erreur lors de la sauvegarde : ' . $e->getMessage()]);
}
