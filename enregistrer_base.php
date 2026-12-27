<?php
// Configuration de la base de données
$host = 'localhost'; // À adapter selon votre configuration
$dbname = 'indicator'; // À adapter
$username = 'indicator'; // À adapter
$password = 'indicator1'; // À adapter

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}


// Récupérer les données envoyées
$nomUtilisateur = $_POST['nomUtilisateur'] ?? '';
$description = $_POST['description'] ?? '';
$data = $_POST['data'] ?? '';
$typeGraphe = $_POST['typeGraphe'] ?? '';

// Vérifier que les données sont présentes
if (empty($nomUtilisateur) || empty($data)) {
    echo "Erreur : Données manquantes.";
    exit;
}
// créer le lien
$lienFichier='./pages_enregistrees/' . $nomUtilisateur. '/'. $nomUtilisateur.'.html';

// Insérer dans la table `graphes`


try {
    $pdo->beginTransaction();

    // Insérer dans la table `graphes`
    $stmtGraphe = $pdo->prepare("
        INSERT INTO graphes (titre, description, type_graphe, lien_execution, date_creation, date_modification)
        VALUES (?, ?, ?, ?, NOW(), NOW())
    ");
    $stmtGraphe->execute([$nomUtilisateur, $description, $typeGraphe, $lienFichier]);
    $idGraphe = $pdo->lastInsertId();

    // Insérer dans la table `donnees_graphes`
    // Ici, on insère $data directement dans la colonne `description`
    $stmtDonnees = $pdo->prepare("
        INSERT INTO donnees_graphes (id_graphe, date, valeur, description, date_ajout)
        VALUES (?, ?, ?, ?, NOW())
    ");

    // Si $data est un JSON, vous pouvez le laisser tel quel ou le formater

    $valeurParDefaut = 0; // Valeur par défaut si non spécifiée
    $dateParDefaut = date('Y-m-d'); // Date par défaut si non spécifiée

    // Exécution de la requête avec $data inséré dans `description`
    $stmtDonnees->execute([
        $idGraphe,
        $dateParDefaut,
        $valeurParDefaut,
        $data // $data est inséré directement dans `description`
    ]);

    $pdo->commit();
    echo "Graphe enregistré avec succès !";
} catch (Exception $e) {
    $pdo->rollBack();
    echo "Erreur : " . $e->getMessage();
}
?>




