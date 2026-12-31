<?php
require_once __DIR__ . '/autoload.php';
use PhpOffice\PhpSpreadsheet\IOFactory;

// Configuration de la base de données
$dbHost = 'localhost';
$dbUser = 'root';
$dbPass = 'root';
$dbName = 'indicator';

// Connexion à la base de données
try {
    $pdo = new PDO("mysql:host=$dbHost;dbname=$dbName", $dbUser, $dbPass);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// Traitement du formulaire
if ($_SERVER['REQUEST_METHOD'] == 'POST' && isset($_FILES['excel_file'])) {
    $file = "uploads/taches.xls";

    try {
        $spreadsheet = IOFactory::load($file);
        $worksheet = $spreadsheet->getActiveSheet();
        $data = $worksheet->toArray();

        // On suppose que la première ligne contient les noms des colonnes
        $headers = array_shift($data);
        $tableName = 'table_import'; // Nom de la table à créer

        // Création de la table
        $createTableSQL = "CREATE TABLE IF NOT EXISTS $tableName (id INT AUTO_INCREMENT PRIMARY KEY";
        foreach ($headers as $header) {
            $columnName = preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($header));
            $createTableSQL .= ", `$columnName` VARCHAR(255)";
        }
        $createTableSQL .= ")";

        $pdo->exec($createTableSQL);

        // Insertion des données
        $insertSQL = "INSERT INTO $tableName (";
        $insertSQL .= implode(", ", array_map(function($h) { return "`" . preg_replace('/[^a-zA-Z0-9_]/', '_', strtolower($h)) . "`"; }, $headers));
        $insertSQL .= ") VALUES (";
        $insertSQL .= implode(", ", array_fill(0, count($headers), "?"));
        $insertSQL .= ")";

        $stmt = $pdo->prepare($insertSQL);

        foreach ($data as $row) {
            $stmt->execute($row);
        }

        echo "<p>Importation terminée avec succès !</p>";
    } catch (Exception $e) {
        echo "<p>Erreur : " . $e->getMessage() . "</p>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Importer Excel vers MySQL</title>
</head>
<body>
    <h1>Importer un fichier Excel vers MySQL</h1>
    <form method="post" enctype="multipart/form-data">
        <input type="file" name="excel_file" accept=".xlsx, .xls" required>
        <button type="submit">Importer</button>
    </form>
</body>
</html>
