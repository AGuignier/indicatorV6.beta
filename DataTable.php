<?php
$fichier = 'donnees.txt';

// Lire le fichier

$lignes = file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lignes === false) {
    die("Erreur : Impossible de lire le fichier.");
}

// Récupérer les en-têtes
$enTetes = explode("\t", array_shift($lignes));

// Préparer les données
$données = [];
foreach ($lignes as $ligne) {
    $colonne = explode("\t", $ligne);
    $entrée = [];
    foreach ($enTetes as $index => $enTete) {
        $entrée[$enTete] = $colonne[$index] ?? '';
    }
    $données[] = $entrée;
}

// Connexion à la base de données
$pdo = new PDO('mysql:host=localhost;dbname=indicator', 'root', '', [
    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
]);

// Créer la table dynamiquement

$colonnesSQL = [];
foreach ($enTetes as $enTete) {
    $colonnesSQL[] = "`" . str_replace(' ', '_', $enTete) . "` TEXT";
}
$pdo->exec("CREATE TABLE IF NOT EXISTS actions (" . implode(", ", $colonnesSQL) . ")");

// Insérer les données

$colonnes = implode(", ", array_map(function($enTete) {
    return "`" . str_replace(' ', '_', $enTete) . "`";
}, $enTetes));

$placeholders = implode(", ", array_map(function($enTete) {
    return ":" . str_replace(' ', '_', $enTete);
}, $enTetes));

$stmt = $pdo->prepare("INSERT INTO actions ($colonnes) VALUES ($placeholders)");

foreach ($données as $ligne) {
    $params = [];
    foreach ($enTetes as $enTete) {
        $cle = str_replace(' ', '_', $enTete);
        $params[":$cle"] = $ligne[$enTete];
    }
    $stmt->execute($params);
}

echo "Données importées avec succès !";
?>
