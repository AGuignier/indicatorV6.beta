<?php
session_start();
require_once 'db_connect.php'; // Fichier de connexion à la base de données

if ($_SERVER["REQUEST_METHOD"] == "POST") {
    // NETTOYAGE : Supprime les espaces invisibles et force les minuscules
    $email = strtolower(trim($_POST['email']));
    $password = $_POST['password'];

    // Requête pour vérifier l'utilisateur
    $sql = "SELECT id, nom, email, mot_de_passe, client_id FROM utilisateurs WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $user = $result->fetch_assoc();
        // Vérifie le mot de passe
        if (password_verify($password, $user['mot_de_passe'])) {
            // Démarre la session
            $_SESSION['user_id'] = (int)$user['id'];
            $_SESSION['user_nom'] = $user['nom'];
            $_SESSION['client_id'] = (int)$user['client_id'];

            // Redirige vers index.php après une connexion réussie
            header("Location: index.php");
            exit();
        } else {
            // Mot de passe incorrect
            echo "<script>alert('Mot de passe incorrect.'); window.location.href='login.html';</script>";
        }
    } else {
        // Utilisateur non trouvé
        echo "<script>alert('Utilisateur non trouvé ou email incorrect.'); window.location.href='login.html';</script>";
    }
} else {
    // Si la page est accédée directement sans soumission du formulaire
    header("Location: login.html");
    exit();
}
?>
