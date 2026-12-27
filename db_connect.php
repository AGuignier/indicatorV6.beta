<?php
$servername = "localhost";
$username = "indicator1";
$password = "indicator1";
$dbname = "indicator";

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die("Connection failed: " . $conn->connect_error);
}
?>