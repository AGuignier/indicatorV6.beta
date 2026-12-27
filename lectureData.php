<?php
$fichier = 'donnees.txt';

if (!file_exists($fichier)) {
    die("Le fichier '$fichier' n'existe pas.");
}

$lignes = file($fichier, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
if ($lignes === false) {
    die("Erreur lors de la lecture du fichier.");
}

$enTetes = explode("\t", array_shift($lignes));
$données = [];

foreach ($lignes as $ligne) {
    $colonne = explode("\t", $ligne);
    $entrée = [];

    foreach ($enTetes as $index => $enTete) {
        $entrée[$enTete] = $colonne[$index] ?? '';
    }

    $données[] = $entrée;
}

// Afficher les données
echo "<table border='1'>";
echo "<tr><th>" . implode("</th><th>", $enTetes) . "</th></tr>";

foreach ($données as $ligne) {
    echo "<tr>";
    foreach ($enTetes as $enTete) {
        echo "<td>" . htmlspecialchars($ligne[$enTete] ?? '') . "</td>";
    }
    echo "</tr>";
}
echo "</table>";


?>


