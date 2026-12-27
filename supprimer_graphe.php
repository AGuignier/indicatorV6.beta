<?php
// Connexion à la base de données
$host = 'localhost';
$dbname = 'indicator';
$username = 'indicator';
$password = 'indicator1';

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8", $username, $password);
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    // Récupérer l'ID du graphe à supprimer
    $idGraphe = $_POST['id'] ?? null;

    if (!$idGraphe) {
        echo "Erreur : ID du graphe non spécifié.";
        exit;
    }

    // Commencer une transaction
    $pdo->beginTransaction();

    // Supprimer les données associées dans la table `donnees_graphes`
    $stmtDonnees = $pdo->prepare("DELETE FROM donnees_graphes WHERE id_graphe = ?");
    $stmtDonnees->execute([$idGraphe]);

    // Supprimer le graphe dans la table `graphes`
    $stmtGraphe = $pdo->prepare("DELETE FROM graphes WHERE id = ?");
    $stmtGraphe->execute([$idGraphe]);

    // Valider la transaction
    $pdo->commit();

    echo "Graphe supprimé avec succès !";
} catch (Exception $e) {
    // En cas d'erreur, annuler la transaction
    if (isset($pdo) && $pdo->inTransaction()) {
        $pdo->rollBack();
    }
    echo "Erreur : " . $e->getMessage();
}
?>
