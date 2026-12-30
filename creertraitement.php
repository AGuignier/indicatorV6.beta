<?php
// traitement.php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/storage.php';

//1 connexion base
try {
    $pdo = new PDO("mysql:host=$servername;dbname=$dbname;charset=utf8", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION
    ]);
} catch (PDOException $e) {
    die("Erreur de connexion à la base de données : " . $e->getMessage());
}

// 2. Stokage des données
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    
    // Récupération des données du formulaire
    $donnees_saisies = $_POST['data'] ?? '';
    $question_saisie = $_POST['question'] ?? '';
    $userId = (int)($_SESSION['user_id'] ?? 0);
    if ($userId <= 0) {
        die("Session utilisateur manquante. Reconnecte-toi.");
    }

    if (!empty($question_saisie) && !empty($donnees_saisies)) {
        try {
            // ÉTAPE 1 : Insertion BDD et mise à jour du titre

            $stmt = $pdo->prepare("INSERT INTO graphes (question) VALUES (:question)");
            $stmt->execute([':question' => $question_saisie]);
            
            $idGraphe = $pdo->lastInsertId();

            $graphColumns = $pdo->query('SHOW COLUMNS FROM graphes')->fetchAll(PDO::FETCH_COLUMN);
            if (in_array('utilisateur', $graphColumns, true)) {
                $stmtUtilisateur = $pdo->prepare('UPDATE graphes SET utilisateur = :utilisateur WHERE id = :id');
                $stmtUtilisateur->execute([':utilisateur' => $userId, ':id' => $idGraphe]);
            }

            $titre = "graphe_" . $idGraphe;
            
            $stmtUpdate = $pdo->prepare("UPDATE graphes SET titre = :titre WHERE id = :id");
            $stmtUpdate->execute([':titre' => $titre, ':id' => $idGraphe]);

            // ÉTAPE 2 : Création du dossier serveur

            $cheminDossier = graphStorageDir($userId, (int)$idGraphe);

            // ÉTAPE 3 : Enregistrement du fichier donnees.txt

            $cheminFichier = $cheminDossier . "/donnees.txt";
            file_put_contents($cheminFichier, $donnees_saisies);

              // ÉTAPE 4 :Définir le mode de traitement en fonction de la taille du fichier en octets
              
              $taille_max = 00000; 
              $taille=strlen($donnees_saisies);
              $traitement="mistral4.php";
              if ($taille > $taille_max) {
            // Plus de 1 Mo -> Lancement du traitement 2
            $traitement="construireDonneesGraphe2.php";
} else {
    // 1 Mo ou moins -> Lancement du traitement 1
   $traitement="mistral4.php";;
}
            // =========================================================================
            // FIN : Stockage des variables en SESSION pour les transmettre 
            // =========================================================================
            $_SESSION['dernier_graphe'] = [
                'id'             => $idGraphe,
                'titre'          => $titre,
                'question'       => $question_saisie,
                'donnees'        => $donnees_saisies,
                'chemin_dossier' => $cheminDossier,
                'chemin_fichier' => $cheminFichier
            ];

            // Redirection immédiate 
            
            header("Location: $traitement");
            exit;

        } catch (Exception $e) {
            die("Une erreur est survenue lors du traitement : " . $e->getMessage());
        }
    } else {
        die("Erreur : Tous les champs du formulaire sont obligatoires.");
    }
} else {
    // Si quelqu'un tente d'accéder à cette page sans envoyer de formulaire
    header("Location: " . $_SERVER['HTTP_REFERER']);
    exit;
}
?>