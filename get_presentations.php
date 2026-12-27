<?php
header('Content-Type: application/json');
require_once 'db_connect.php';

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['error' => "Échec de la connexion : " . $conn->connect_error]));
}

$sql = "SELECT id, nom, date_creation FROM presentations";
$result = $conn->query($sql);

$presentations = [];
if ($result->num_rows > 0) {
    while ($row = $result->fetch_assoc()) {
        $presentations[] = [
            'id' => $row['id'],
            'nom' => $row['nom'],
            'date_creation' => $row['date_creation']
        ];
    }
}

$conn->close();
echo json_encode($presentations);
?>