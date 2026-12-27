<?php
require_once 'C:\xampp\htdocs\indicator\src\SimpleXLSX.php';
if (class_exists('SimpleXLSX')) {
    echo "OK : SimpleXLSX est chargé !";
} else {
    echo "ERREUR : SimpleXLSX non trouvé.";
}
?>
