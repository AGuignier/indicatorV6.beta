<?php
require_once 'db_connect.php';

// Récupération et nettoyage strict des données (Espaces supprimés et email en minuscules)
$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';

// Validation des champs obligatoires
if (empty($email) || empty($prenom) || empty($nom) || empty($password)) {
    header("Location: register.html?error=empty_fields");
    exit();
}

// 1. Vérification de l'unicité de l'email
$sql_check = "SELECT id FROM utilisateurs WHERE email = ?";
$stmt_check = $conn->prepare($sql_check);
$stmt_check->bind_param("s", $email);
$stmt_check->execute();
$stmt_check->store_result();

if ($stmt_check->num_rows > 0) {
    // Si l'email existe déjà, redirection avec l'erreur correspondante
    $stmt_check->close();
    $conn->close();
    header("Location: register.html?error=email_exists");
    exit();
}
$stmt_check->close();

// 2. Hachage sécurisé du mot de passe
$hashed_password = password_hash($password, PASSWORD_DEFAULT);

// 3. Insertion du nouvel utilisateur dans la base de données
$sql_insert = "INSERT INTO utilisateurs (email, prenom, nom, mot_de_passe) VALUES (?, ?, ?, ?)";
$stmt_insert = $conn->prepare($sql_insert);
$stmt_insert->bind_param("ssss", $email, $prenom, $nom, $hashed_password);

if ($stmt_insert->execute()) {
    $stmt_insert->close();
    $conn->close();
    // Redirection vers la page de succès
    header("Location: register_success.html");
    exit();
} else {
    $stmt_insert->close();
    $conn->close();
    header("Location: register.html?error=registration_failed");
    exit();
}
?>
