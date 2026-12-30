<?php
ini_set('display_errors', '0');
session_start();
require_once __DIR__ . '/db_connect.php';

header('Content-Type: application/json; charset=utf-8');

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId <= 0) {
    http_response_code(401);
    echo json_encode(['error' => 'Session utilisateur requise.']);
    exit;
}

$dossierId = isset($_GET['dossier']) && $_GET['dossier'] !== '' ? (int)$_GET['dossier'] : null;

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
    $required = ['version', 'idgraphe_origine', 'requete', 'valeurs', 'utilisateur'];
    $missing = array_diff($required, $columns);
    if ($missing) {
        http_response_code(500);
        echo json_encode([
            'error' => 'Migration requise. Colonnes graphes manquantes : ' . implode(', ', $missing) . '. Exécutez sql/add_graphes_requete_valeurs.sql puis sql/add_graphes_versions.sql.',
        ]);
        exit;
    }

    $folderStmt = $pdo->prepare('SELECT id, nom_dossier, parent_id FROM dossiers_graphes WHERE utilisateur = ? ORDER BY nom_dossier');
    $folderStmt->execute([$userId]);
    $folderRows = $folderStmt->fetchAll();

    $dossierSelect = in_array('id_dossier', $columns, true) ? 'id_dossier' : 'NULL AS id_dossier';
    $graphStmt = $pdo->prepare(
        "SELECT id, titre, description, type_graphe, lien_donnees, lien_execution, lien_imagegraph,
                date_creation, date_modification, $dossierSelect, version, idgraphe_origine,
                CASE WHEN requete IS NOT NULL AND requete <> '' AND valeurs IS NOT NULL AND valeurs <> ''
                     THEN 1 ELSE 0 END AS peut_versionner
         FROM graphes WHERE utilisateur = ?"
    );
    $graphStmt->execute([$userId]);
    $graphRows = $graphStmt->fetchAll();
} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => 'Impossible de charger les graphes et les dossiers.']);
    exit;
}

$foldersById = [];
$children = [];
foreach ($folderRows as $folder) {
    $id = (int)$folder['id'];
    $parentId = $folder['parent_id'] === null ? 0 : (int)$folder['parent_id'];
    $foldersById[$id] = $folder;
    $children[$parentId][] = $folder;
}

$currentFolderKey = $dossierId === null ? 0 : $dossierId;
$rootsByFolder = [];
$groups = [];
foreach ($graphRows as $row) {
    $folderKey = $row['id_dossier'] === null ? 0 : (int)$row['id_dossier'];
    $rootId = !empty($row['idgraphe_origine']) ? (int)$row['idgraphe_origine'] : (int)$row['id'];
    $rootsByFolder[$folderKey][$rootId] = true;
    if ($folderKey === $currentFolderKey) {
        $groups[$rootId][] = $row;
    }
}

$folders = [];
foreach ($children[$currentFolderKey] ?? [] as $folder) {
    $id = (int)$folder['id'];
    $folders[] = [
        'id' => $id,
        'nom' => $folder['nom_dossier'],
        'nb_elements' => count($children[$id] ?? []) + count($rootsByFolder[$id] ?? []),
    ];
}

$chemin = [];
$cursor = $dossierId;
while ($cursor && isset($foldersById[$cursor])) {
    $folder = $foldersById[$cursor];
    array_unshift($chemin, ['id' => (int)$folder['id'], 'nom' => $folder['nom_dossier']]);
    $cursor = $folder['parent_id'] === null ? null : (int)$folder['parent_id'];
}

$graphs = [];
foreach ($groups as $rootId => $versions) {
    usort($versions, static fn(array $a, array $b): int => (int)$a['version'] <=> (int)$b['version']);
    $latest = $versions[count($versions) - 1];
    $origin = $latest;
    foreach ($versions as $version) {
        if ((int)$version['id'] === $rootId) {
            $origin = $version;
            break;
        }
    }

    $versionItems = array_map(static function (array $row): array {
        return [
            'id' => (int)$row['id'],
            'version' => (int)$row['version'],
            'titre' => $row['titre'],
            'description' => $row['description'],
            'type_graphe' => $row['type_graphe'],
            'lien_donnees' => $row['lien_donnees'],
            'lien_execution' => $row['lien_execution'],
            'lien_imagegraph' => $row['lien_imagegraph'],
            'date_creation' => $row['date_creation'],
            'date_modification' => $row['date_modification'],
        ];
    }, $versions);

    $graphs[] = [
        'id' => (int)$latest['id'],
        'idgraphe_origine' => $rootId,
        'titre' => $latest['titre'],
        'description' => $latest['description'],
        'type_graphe' => $latest['type_graphe'],
        'lien_donnees' => $latest['lien_donnees'],
        'lien_execution' => $latest['lien_execution'],
        'lien_imagegraph' => $latest['lien_imagegraph'],
        'date_creation' => $latest['date_creation'],
        'date_modification' => $latest['date_modification'],
        'peut_versionner' => (bool)($origin['peut_versionner'] ?? 0),
        'versions' => $versionItems,
    ];
}

usort($graphs, static fn(array $a, array $b): int => strcmp((string)$b['date_modification'], (string)$a['date_modification']));

echo json_encode([
    'dossier_courant' => $dossierId,
    'chemin' => $chemin,
    'dossiers' => $folders,
    'graphes' => $graphs,
], JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
