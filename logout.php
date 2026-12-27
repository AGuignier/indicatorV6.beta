<?php
session_start();
session_unset();
session_destroy();
header("Location: login.html"); // Redirige vers la page de connexion
exit();
?>