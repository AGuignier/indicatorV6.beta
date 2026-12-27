<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);
require_once 'db_connect.php';

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Échec de la connexion : " . $conn->connect_error);
}

$sql = "SELECT id, titre, description, lien_imagegraph FROM graphes";
$result = $conn->query($sql);

$graphes = array();
try {
if ($result->num_rows > 0) {
    while($row = $result->fetch_assoc()) {
        $graphes[] = $row;
    }
}

$conn->close();

header('Content-Type: application/json');
echo json_encode($graphes);
    exit; // Crucial pour éviter les lignes vides après
} catch (Exception $e) {
    http_response_code(500);
    echo json_encode(["error" => $e->getMessage()]);
    exit;
}
    
?>