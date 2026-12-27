<?php

$local = __DIR__ . '/config.local.php';
if (file_exists($local)) {
    require $local;
}


 ?>
