<?php
session_start();
$userId = $_SESSION['user_id'] ?? 1; // adaptez selon votre gestion des utilisateurs

$host = "localhost"; $dbname = "indicator"; $username = "indicator"; $password = "indicator1";
try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die(json_encode(['error' => 'Connexion impossible']));
}

// Dossier courant (NULL = "Mon espace")
$dossierId = (isset($_GET['dossier']) && $_GET['dossier'] !== '') ? (int)$_GET['dossier'] : null;

// 1) Fil d'Ariane : on remonte les parents
$chemin = [];
$d = $dossierId;
while ($d) {
    $st = $pdo->prepare("SELECT id, nom_dossier, parent_id FROM dossiers_graphes WHERE id = ?");
    $st->execute([$d]);
    $row = $st->fetch(PDO::FETCH_ASSOC);
    if (!$row) break;
    array_unshift($chemin, ['id' => (int)$row['id'], 'nom' => $row['nom_dossier']]);
    $d = $row['parent_id'] ? (int)$row['parent_id'] : null;
}

// 2) Sous-dossiers (avec comptage du contenu)
$folders = [];
if ($dossierId === null) {
    $st = $pdo->prepare("SELECT d.id, d.nom_dossier,
            (SELECT COUNT(*) FROM dossiers_graphes f WHERE f.parent_id = d.id) +
            (SELECT COUNT(*) FROM graphes g WHERE g.id_dossier = d.id) AS nb_elements
        FROM dossiers_graphes d
        WHERE d.parent_id IS NULL AND d.utilisateur = ?
        ORDER BY d.nom_dossier");
    $st->execute([$userId]);
} else {
    $st = $pdo->prepare("SELECT d.id, d.nom_dossier,
            (SELECT COUNT(*) FROM dossiers_graphes f WHERE f.parent_id = d.id) +
            (SELECT COUNT(*) FROM graphes g WHERE g.id_dossier = d.id) AS nb_elements
        FROM dossiers_graphes d
        WHERE d.parent_id = ? AND d.utilisateur = ?
        ORDER BY d.nom_dossier");
    $st->execute([$dossierId, $userId]);
}
foreach ($st->fetchAll(PDO::FETCH_ASSOC) as $f) {
    $folders[] = ['id' => (int)$f['id'], 'nom' => $f['nom_dossier'], 'nb_elements' => (int)$f['nb_elements']];
}

// 3) Graphes du dossier courant (NULL = racine "Mon espace")
try {
    if ($dossierId === null) {
        $st = $pdo->prepare("SELECT id, titre, description, type_graphe, lien_donnees, lien_execution, lien_imagegraph
                           FROM graphes WHERE id_dossier IS NULL AND utilisateur = ? ORDER BY date_creation DESC");
        $st->execute([$userId]);
    } else {
        $st = $pdo->prepare("SELECT id, titre, description, type_graphe, lien_donnees, lien_execution, lien_imagegraph
                             FROM graphes WHERE id_dossier = ? AND utilisateur = ? ORDER BY date_creation DESC");
        $st->execute([$dossierId, $userId]);
    }
    $graphes = $st->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Fallback : colonne id_dossier absente → on filtre quand même par utilisateur
    $st = $pdo->prepare("SELECT id, titre, description, type_graphe, lien_donnees, lien_execution, lien_imagegraph
                            FROM graphes WHERE utilisateur = ? ORDER BY date_creation DESC");
    $st->execute([$userId]);
    $graphes = $st->fetchAll(PDO::FETCH_ASSOC);
}

header('Content-Type: application/json');
echo json_encode([
    'dossier_courant' => $dossierId,
    'chemin'    => $chemin,
    'dossiers'  => $folders,
    'graphes'   => $graphes
]);
?>