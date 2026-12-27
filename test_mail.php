<?php
// Configuration basique pour l'envoi d'email
$to = "aguignier@g2dev.com"; // Remplace par ton email réel
$subject = "Test d'envoi d'email depuis XAMPP";
$message = "Bonjour,\n\nCeci est un email de test envoyé depuis ton serveur local XAMPP.\n\nCordialement,\nTon site web";
$headers = "From: no-reply@ton-site.com";

// Envoie l'email
$success = mail($to, $subject, $message, $headers);

// Affiche le résultat
if ($success) {
    echo "<h2 style='color: green;'>Email envoyé avec succès !</h2>";
    echo "<p>Vérifie ta boîte de réception (ou les spams).</p>";
} else {
    echo "<h2 style='color: red;'>Échec de l'envoi de l'email.</h2>";
    echo "<p>Vérifie la configuration SMTP dans php.ini et sendmail.ini.</p>";
}

// Affiche les informations de configuration PHP
echo "<h3>Configuration actuelle de PHP :</h3>";
echo "<pre>";
echo "SMTP : " . ini_get('SMTP') . "\n";
echo "smtp_port : " . ini_get('smtp_port') . "\n";
echo "sendmail_from : " . ini_get('sendmail_from') . "\n";
echo "sendmail_path : " . ini_get('sendmail_path') . "\n";
echo "</pre>";
?>
