<?php
require_once 'connexion_bdd.php';
require_once __DIR__ . '/lib/XlsxReader.php'; // Chemin relatif

$uploadDir = __DIR__ . '/uploads/';
$filePattern = $uploadDir . '*.xlsx';
$files = glob($filePattern);

if (empty($files)) {
    die("Aucun fichier XLSX trouvé dans le dossier 'uploads'.");
}

$filePath = $files[0];

try {
    $rows = XlsxReader::load($filePath);
    if (empty($rows)) {
        die("Le fichier XLSX est vide.");
    }

    $line1 = implode(", ", $rows[0]);

    $stmt = $conn->prepare("
        INSERT INTO jeux_de_données
        (Nom, Origine, Nom_fichier, Format)
        VALUES (:nom, :origine, :nom_fichier, :format)
    ");
    $stmt->bindParam(':nom', $line1);
    $stmt->bindValue(':origine', "Excel (XLSX)");
    $stmt->bindValue(':nom_fichier', basename($filePath));
    $stmt->bindValue(':format', "xlsx");
    $stmt->execute();

    echo "Succès : Analyse terminée et données insérées dans la base.";
} catch (Exception $e) {
    echo "Erreur : " . $e->getMessage();
}
?>
