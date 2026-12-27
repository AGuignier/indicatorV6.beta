<?php
require_once 'SimpleXLSX.php';
require_once 'connexion_bdd.php'; // Fichier pour la connexion à la base de données

$filePath = 'uploads/*.*' ;

if ($xlsx = SimpleXLSX::parse($filePath)) {
    $rows = $xlsx->rows();
    $line1 = implode(", ", $rows[0]);

    // Insérer dans la base de données
    $stmt = $conn->prepare("INSERT INTO jeux_de_données (Nom, Origine, Nom_fichier, Format) VALUES (:nom, :origine, :nom_fichier, :format)");
    $stmt->bindParam(':nom', $line1);
    $stmt->bindParam(':origine', "Excel");
    $stmt->bindParam(':nom_fichier', basename($filePath));
    $stmt->bindParam(':format', "xlsx");
    $stmt->execute();

    echo "Analyse terminée et données insérées dans la base.";
} else {
    echo SimpleXLSX::parseError();
}
?>
