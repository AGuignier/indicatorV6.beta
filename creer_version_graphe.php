<?php
ini_set('display_errors', '0');
session_start();
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/graph_version_tools.php';

header('Content-Type: application/json; charset=utf-8');

function graphVersionError(int $status, string $message): void {
    http_response_code($status);
    echo json_encode(['error' => $message], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    graphVersionError(405, 'Méthode POST requise.');
}

$userId = (int)($_SESSION['user_id'] ?? 0);
$graphId = (int)($_POST['id'] ?? 0);
$editId = (int)($_POST['edit_id'] ?? 0);
$data = (string)($_POST['data'] ?? '');
if ($userId <= 0) {
    graphVersionError(401, 'Session utilisateur requise.');
}
if ($graphId <= 0 || trim($data) === '') {
    graphVersionError(400, 'Les champs id et data sont obligatoires.');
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
} catch (Throwable $e) {
    graphVersionError(500, 'Base MySQL inaccessible ou table graphes absente.');
}

$required = ['version', 'idgraphe_origine', 'requete', 'valeurs', 'utilisateur'];
$missing = array_diff($required, $columns);
if ($missing) {
    graphVersionError(500, 'Migration requise. Colonnes manquantes : ' . implode(', ', $missing) . '. Exécutez sql/add_graphes_requete_valeurs.sql puis sql/add_graphes_versions.sql.');
}

$stmt = $pdo->prepare('SELECT * FROM graphes WHERE id = ? AND utilisateur = ?');
$stmt->execute([$graphId, $userId]);
$selected = $stmt->fetch();
if (!$selected) {
    graphVersionError(404, 'Graphe introuvable ou non autorisé.');
}
if ($editId > 0 && $editId !== (int)$selected['id']) {
    graphVersionError(400, 'Le paramètre edit_id doit correspondre au graphe à modifier.');
}

$rootId = !empty($selected['idgraphe_origine']) ? (int)$selected['idgraphe_origine'] : (int)$selected['id'];
$origin = $selected;
if ($rootId !== (int)$selected['id']) {
    $stmt = $pdo->prepare('SELECT * FROM graphes WHERE id = ? AND utilisateur = ?');
    $stmt->execute([$rootId, $userId]);
    $origin = $stmt->fetch();
    if (!$origin) {
        graphVersionError(404, 'Graphe origine introuvable ou non autorisé.');
    }
}

if (trim((string)$origin['requete']) === '' || trim((string)$origin['valeurs']) === '') {
    graphVersionError(422, 'Le graphe origine ne contient pas sa requête SQL et ses valeurs. Les versions ne peuvent pas être créées pour ce graphe.');
}

$originalValues = json_decode((string)$origin['valeurs'], true);
if (!is_array($originalValues) || !isset($originalValues[0]) || !is_array($originalValues[0])) {
    graphVersionError(422, 'Les valeurs JSON du graphe origine sont invalides.');
}
$expectedColumns = array_keys($originalValues[0]);
$sourceId = $editId > 0 ? $editId : $rootId;
$sourceDir = __DIR__ . "/stockage/utilisateurs/$userId/graphes/$sourceId";
$oldDataPath = $sourceDir . '/donnees.csv';
$htmlPath = $sourceDir . '/graphe.html';

if (!is_file($oldDataPath)) {
    graphVersionError(422, 'L’ancien jeu de données du graphe origine est introuvable ; la comparaison est impossible.');
}
if (!is_file($htmlPath)) {
    graphVersionError(422, 'Le fichier HTML du graphe origine est introuvable dans son espace de stockage.');
}

$oldData = @file_get_contents($oldDataPath);
$html = @file_get_contents($htmlPath);
if ($oldData === false || $html === false) {
    graphVersionError(422, 'Impossible de lire l’ancien jeu de données ou le HTML du graphe origine.');
}

try {
    $sql = graphVersionValidateSelectSql((string)$origin['requete']);
    $comparison = graphVersionCompareDatasets($oldData, $data, $sql);
    [$db, $importedColumns, $rowCount] = graphVersionImportDataToSqlite($data);
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (InvalidArgumentException $e) {
    graphVersionError(422, $e->getMessage());
} catch (PDOException $e) {
    graphVersionError(422, 'Les nouvelles données sont incompatibles avec la requête du graphe origine : ' . $e->getMessage());
}

if (count($rows) === 0) {
    graphVersionError(422, 'La requête du graphe origine ne retourne aucune valeur avec les nouvelles données.');
}

$actualColumns = array_keys($rows[0]);
if ($actualColumns !== $expectedColumns) {
    graphVersionError(
        422,
        'Les colonnes produites ne correspondent pas au graphe origine. Attendues : ' . implode(', ', $expectedColumns)
        . '. Reçues : ' . implode(', ', $actualColumns) . '.'
    );
}

try {
    $updatedHtml = graphVersionReplaceData($html, $rows);
} catch (InvalidArgumentException $e) {
    graphVersionError(422, $e->getMessage());
}

$valeursJson = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($valeursJson === false) {
    graphVersionError(500, 'Impossible d’encoder les nouvelles valeurs.');
}

if ($editId > 0) {
    $updatedHtml = graphVersionApplyMetadata(
        $updatedHtml,
        (int)$selected['version'],
        (string)$selected['date_creation']
    );

    try {
        $pdo->beginTransaction();
        $lock = $pdo->prepare('SELECT id FROM graphes WHERE id = ? AND utilisateur = ? FOR UPDATE');
        $lock->execute([$editId, $userId]);
        if (!$lock->fetch()) {
            throw new RuntimeException('Version introuvable.');
        }

        $sets = ['requete = :requete', 'valeurs = :valeurs', 'date_modification = CURRENT_TIMESTAMP'];
        $params = [
            ':requete' => $origin['requete'],
            ':valeurs' => $valeursJson,
            ':id' => $editId,
            ':utilisateur' => $userId,
        ];
        if (in_array('lien_imagegraph', $columns, true)) {
            $sets[] = 'lien_imagegraph = NULL';
        }
        $update = $pdo->prepare(
            'UPDATE graphes SET ' . implode(', ', $sets) . ' WHERE id = :id AND utilisateur = :utilisateur'
        );
        $update->execute($params);

        if (@file_put_contents($sourceDir . '/donnees.csv', $data) === false) {
            throw new RuntimeException('Impossible d’enregistrer les données.');
        }
        if (@file_put_contents($sourceDir . '/graphe.html', $updatedHtml) === false) {
            throw new RuntimeException('Impossible d’enregistrer le HTML.');
        }

        $pdo->commit();
    } catch (Throwable $e) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        @file_put_contents($sourceDir . '/donnees.csv', $oldData);
        @file_put_contents($sourceDir . '/graphe.html', $html);
        graphVersionError(500, 'Erreur lors de la modification de la version. Les données précédentes ont été restaurées.');
    }

    echo json_encode([
        'success' => true,
        'mode' => 'updated',
        'id' => $editId,
        'version' => (int)$selected['version'],
        'idgraphe_origine' => $rootId,
        'html' => graphStorageUrl($userId, $editId, 'graphe.html'),
        'csv' => graphStorageUrl($userId, $editId, 'donnees.csv'),
        'rowCount' => $rowCount,
        'comparison' => $comparison,
    ], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

$newDir = null;
try {
    $pdo->beginTransaction();

    $lock = $pdo->prepare('SELECT id FROM graphes WHERE id = ? AND utilisateur = ? FOR UPDATE');
    $lock->execute([$rootId, $userId]);
    if (!$lock->fetch()) {
        throw new RuntimeException('Graphe origine introuvable.');
    }

    $versionStmt = $pdo->prepare(
        'SELECT COALESCE(MAX(version), 0) + 1 FROM graphes WHERE utilisateur = ? AND (id = ? OR idgraphe_origine = ?)'
    );
    $versionStmt->execute([$userId, $rootId, $rootId]);
    $nextVersion = (int)$versionStmt->fetchColumn();

    $insert = [
        'titre' => $origin['titre'],
        'description' => $origin['description'],
        'type_graphe' => $origin['type_graphe'],
        'requete' => $origin['requete'],
        'valeurs' => $valeursJson,
        'version' => $nextVersion,
        'idgraphe_origine' => $rootId,
        'utilisateur' => $userId,
    ];
    foreach (['question', 'id_dossier'] as $optionalColumn) {
        if (in_array($optionalColumn, $columns, true)) {
            $insert[$optionalColumn] = $origin[$optionalColumn];
        }
    }

    $insertColumns = array_keys($insert);
    $placeholders = array_map(static fn(string $column): string => ':' . $column, $insertColumns);
    $insertStmt = $pdo->prepare(
        'INSERT INTO graphes (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $placeholders) . ')'
    );
    $insertStmt->execute($insert);
    $newId = (int)$pdo->lastInsertId();

    $dateStmt = $pdo->prepare('SELECT date_creation FROM graphes WHERE id = ?');
    $dateStmt->execute([$newId]);
    $createdAt = (string)$dateStmt->fetchColumn();
    $updatedHtml = graphVersionApplyMetadata($updatedHtml, $nextVersion, $createdAt);

    $newDir = graphStorageDir($userId, $newId);
    if (@file_put_contents($newDir . '/donnees.csv', $data) === false) {
        throw new RuntimeException('Impossible d’enregistrer les données.');
    }
    if (@file_put_contents($newDir . '/graphe.html', $updatedHtml) === false) {
        throw new RuntimeException('Impossible d’enregistrer le HTML.');
    }

    $htmlUrl = graphStorageUrl($userId, $newId, 'graphe.html');
    $csvUrl = graphStorageUrl($userId, $newId, 'donnees.csv');
    $sets = ['lien_execution = :lien_execution', 'lien_donnees = :lien_donnees'];
    $params = [
        ':lien_execution' => $htmlUrl,
        ':lien_donnees' => $csvUrl,
        ':id' => $newId,
    ];
    if (in_array('lien_imagegraph', $columns, true)) {
        $sets[] = 'lien_imagegraph = NULL';
    }
    $update = $pdo->prepare('UPDATE graphes SET ' . implode(', ', $sets) . ' WHERE id = :id');
    $update->execute($params);

    $pdo->commit();
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    if ($newDir !== null && is_dir($newDir)) {
        foreach (['donnees.csv', 'graphe.html'] as $file) {
            if (is_file($newDir . '/' . $file)) {
                @unlink($newDir . '/' . $file);
            }
        }
        @rmdir($newDir);
    }
    graphVersionError(500, 'Erreur lors de la création de la version. Aucune version nouvelle n’a été conservée.');
}

echo json_encode([
    'success' => true,
    'mode' => 'created',
    'id' => $newId,
    'version' => $nextVersion,
    'idgraphe_origine' => $rootId,
    'html' => $htmlUrl,
    'csv' => $csvUrl,
    'rowCount' => $rowCount,
    'comparison' => $comparison,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
