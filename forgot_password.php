<?php
require_once 'db_connect.php';

// Inclusion des fichiers nécessaires de PHPMailer
require 'PHPMailer/src/Exception.php';
require 'PHPMailer/src/PHPMailer.php';
require 'PHPMailer/src/SMTP.php';

use PHPMailer\PHPMailer\PHPMailer;
use PHPMailer\PHPMailer\Exception;

if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['email'])) {
    $email = filter_var($_POST['email'], FILTER_SANITIZE_EMAIL);

    // 1. Vérifier si l'email existe en base de données
    $sql = "SELECT id FROM utilisateurs WHERE email = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows == 1) {
        // 2. Générer un token unique et une date d'expiration (1 heure)
        $token = bin2hex(random_bytes(32));
        $expire = date("Y-m-d H:i:s", strtotime("+1 hour"));

        // 3. Enregistrer le token dans la fiche utilisateur
        $sql_update = "UPDATE utilisateurs SET reset_token = ?, reset_token_expiry = ? WHERE email = ?";
        $stmt_update = $conn->prepare($sql_update);
        $stmt_update->bind_param("sss", $token, $expire, $email);
        $stmt_update->execute();

        // 4. Configurer l'envoi de l'e-mail via le SMTP OVH
        $mail = new PHPMailer(true);

        try {
            // Activer le mode débogage pour voir l'erreur exacte si ça bloque encore
            $mail->SMTPDebug = 0; // Passez à 2 si vous voulez voir tout le log de connexion en cas d'erreur
            
            // Configuration du serveur
            $mail->isSMTP();
            $mail->Host       = 'ssl0.ovh.net';             // Serveur SMTP d'OVH
            $mail->SMTPAuth   = true;
            $mail->Username   = 'aguignier@g2dev.com'; // Remplacer par votre mail OVH complet
            $mail->Password   = 'DZ9g5Bc5Pj5y!YzE';   // Remplacer par le mot de passe du mail
            $mail->SMTPSecure = PHPMailer::ENCRYPTION_SMTPS; // SSL
            $mail->Port       = 465;                        // Port SSL OVH
            $mail->CharSet    = 'UTF-8';

             // IMPORTANT : Contournement des restrictions SSL locales sous Windows/Wamp
            $mail->SMTPOptions = array(
                'ssl' => array(
                    'verify_peer' => false,
                    'verify_peer_name' => false,
                    'allow_self_signed' => true
                )
            );
            
            // Destinataires
            $mail->setFrom('support@g2dev.com', 'Indicator Software');
            $mail->addAddress($email);

            // Contenu du message
            $mail->isHTML(true);
            $mail->Subject = 'Réinitialisation de votre mot de passe - Indicator';
            
            // Lien absolu pointant vers votre fichier reset_password.php local
            $lien = "http://localhost/indicatorV6.X/reset_password.php?token=" . $token;
            
            $mail->Body    = "
                <h3>Demande de réinitialisation de mot de passe</h3>
                <p>Vous avez demandé la modification de votre accès à la plateforme Indicator.</p>
                <p>Cliquez sur le lien ci-dessous pour changer votre mot de passe (valable 1 heure) :</p>
                <p><a href='{$lien}'>{$lien}</a></p>
                <br>
                <p>Si vous n'êtes pas à l'origine de cette demande, vous pouvez ignorer cet e-mail.</p>
            ";

            $mail->send();
            echo "<script>alert('Un e-mail de réinitialisation vous a été envoyé.'); window.location.href='login.html';</script>";
        } catch (Exception $e) {
            echo "<script>alert('L\'e-mail n\'a pas pu être envoyé. Erreur: {$mail->ErrorInfo}'); window.location.href='login.html';</script>";
        }
    } else {
        // Alerte si l'email n'existe pas en base de données
        echo "<script>alert('Cette adresse e-mail n\'est pas enregistrée dans notre système.'); window.location.href='login.html';</script>";
    }
} else {
    header("Location: login.html");
    exit();
}
?>
