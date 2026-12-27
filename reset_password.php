<?php
require_once 'db_connect.php';

$token_valide = false;
$token = "";

// 1. Vérification du token lors de l'affichage de la page
if (isset($_GET['token'])) {
    $token = $_GET['token'];
    $current_time = date("Y-m-d H:i:s");

    $sql = "SELECT id FROM utilisateurs WHERE reset_token = ? AND reset_token_expiry > ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("ss", $token, $current_time);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        $token_valide = true;
    }
}

// 2. Traitement du formulaire de mise à jour
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['password']) && isset($_POST['token'])) {
    $token = $_POST['token'];
    $new_password = password_hash($_POST['password'], PASSWORD_DEFAULT);

    // Mettre à jour le mot de passe et supprimer le token
    $sql_update = "UPDATE utilisateurs SET mot_de_passe = ?, reset_token = NULL, reset_token_expiry = NULL WHERE reset_token = ?";
    $stmt_update = $conn->prepare($sql_update);
    $stmt_update->bind_param("ss", $new_password, $token);
    
    if ($stmt_update->execute()) {
        echo "<script>alert('Votre mot de passe a été modifié avec succès.'); window.location.href='login.html';</script>";
        exit();
    } else {
        echo "<script>alert('Une erreur est survenue.');</script>";
    }
}
?>

<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <title>Indicateur - Nouveau mot de passe</title>
    <!-- Intégrez ici vos styles CSS similaires à login.html -->
    <style>
        body { font-family: Arial, sans-serif; display: flex; justify-content: center; align-items: center; height: 100vh; background-color: #f5f5f5; }
        .card { background: white; padding: 30px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.1); width: 100%; max-width: 400px; }
        .form-group { margin-bottom: 15px; }
        .form-group label { display: block; margin-bottom: 5px; }
        .form-group input { width: 100%; padding: 8px; box-sizing: border-box; border: 1px solid #ccc; border-radius: 4px; }
        button { width: 100%; padding: 10px; background-color: #007bff; color: white; border: none; border-radius: 4px; cursor: pointer; }
        button:hover { background-color: #0056b3; }
         .password-wrapper {
    position: relative;
    display: inline-block;
  }
  <!-- 1. LE STYLE CSS (Inclus directement pour positionner l'œil) -->

  .password-container {
    position: relative;
    display: inline-block;
    width: 250px; /* Ajustez la largeur selon vos besoins */
  }

  .password-container input {
    width: 100%;
    padding: 10px 40px 10px 10px; /* Le "40px" à droite laisse la place pour l'œil */
    font-size: 16px;
    box-sizing: border-box;
  }

  .password-container .toggle-eye {
    position: absolute;
    right: 10px;
    top: 50%;
    transform: translateY(-50%);
    cursor: pointer;
    width: 20px;
    height: 20px;
    display: flex;
    align-items: center;
  }
</style>
    </style>
</head>
<body>

<div class="card">
    <?php if ($token_valide): ?>
        <h2>Nouveau mot de passe</h2>
        <form action="reset_password.php" method="POST" class="form-group">
            <input type="hidden" name="token" value="<?php echo htmlspecialchars($token); ?>">
           
                <label for="password">Saisissez votre nouveau mot de passe :</label>
                <input type="password" id="password" class="form-group input " name="password" required minlength="6">

            
            <button type="submit">Enregistrer le mot de passe</button>
        </form>
    <?php else: ?>
        <h2>Lien invalide ou expiré</h2>
        <p>Le lien de réinitialisation a expiré ou est invalide. Veuillez refaire une demande.</p>
        <a href="login.html">Retour à la page de connexion</a>
    <?php endif; ?>
</div>
<!-- Le JavaScript indispensable pour l'effet de l'œil -->
 
<script>
  const toggleBtn = document.getElementById('toggleBtn');
  const passwordInput = document.getElementById('password');
  const eyeIcon = document.getElementById('eyeIcon');

  // Tracé SVG de l'œil barré (fermé)
  const eyeClosedPath = `<path stroke-linecap="round" stroke-linejoin="round" d="M3.98 8.223A10.477 10.477 0 0 0 1.934 12C3.226 16.338 7.244 19.5 12 19.5c.993 0 1.953-.138 2.863-.395M6.228 6.228A10.451 10.451 0 0 1 12 4.5c4.756 0 8.773 3.162 10.065 7.498a10.522 10.522 0 0 1-4.293 5.774M6.228 6.228 3 3m3.228 3.228 3.65 3.65m7.895 7.895 3 3M17.772 17.772a3 3 0 0 1-4.243-4.243m0 0-3.65-3.65" />`;
  
  // Tracé SVG de l'œil ouvert
  const eyeOpenPath = `<path stroke-linecap="round" stroke-linejoin="round" d="M2.036 12.322a1.012 1.012 0 0 1 0-.639C3.423 7.51 7.36 4.5 12 4.5c4.638 0 8.573 3.007 9.963 7.178.07.207.07.431 0 .639C20.577 16.49 16.64 19.5 12 19.5c-4.638 0-8.573-3.007-9.963-7.178Z" /><path stroke-linecap="round" stroke-linejoin="round" d="M15 12a3 3 0 1 1-6 0 3 3 0 0 1 6 0Z" />`;

  toggleBtn.addEventListener('click', function () {
    if (passwordInput.type === 'password') {
      passwordInput.type = 'text';
      eyeIcon.innerHTML = eyeClosedPath; // Devient l'œil barré
    } else {
      passwordInput.type = 'password';
      eyeIcon.innerHTML = eyeOpenPath;   // Devient l'œil ouvert
    }
  });
</script>

</body>
</html>
