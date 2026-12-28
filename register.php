<?php
require_once 'db_connect.php';

// Récupération et nettoyage strict des données (Espaces supprimés et email en minuscules)
$prenom = trim($_POST['prenom'] ?? '');
$nom = trim($_POST['nom'] ?? '');
$email = strtolower(trim($_POST['email'] ?? ''));
$password = $_POST['password'] ?? '';
$clientNom = trim($_POST['client_nom'] ?? '');

// Validation des champs obligatoires
if (empty($email) || empty($prenom) || empty($nom) || empty($password) || empty($clientNom)) {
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

// 3. Création du client puis de l'utilisateur dans une transaction
$conn->begin_transaction();

try {
    $stmtClient = $conn->prepare("INSERT INTO clients (nom) VALUES (?)");
    $stmtClient->bind_param("s", $clientNom);
    $stmtClient->execute();
    $clientId = $conn->insert_id;
    $stmtClient->close();

    $sql_insert = "INSERT INTO utilisateurs (email, prenom, nom, mot_de_passe, client_id) VALUES (?, ?, ?, ?, ?)";
    $stmt_insert = $conn->prepare($sql_insert);
    $stmt_insert->bind_param("ssssi", $email, $prenom, $nom, $hashed_password, $clientId);
    $stmt_insert->execute();
    $stmt_insert->close();

    $conn->commit();
    $conn->close();
    header("Location: register_success.html");
    exit();
} catch (Throwable $e) {
    $conn->rollback();
    $conn->close();
    header("Location: register.html?error=registration_failed");
    exit();
}
?>
