<?php
header('Content-Type: application/json; charset=utf-8');

//require 'db.php';

// 🔥 récup JSON brut
$data = json_decode(file_get_contents("php://input"), true);

if (!isset($data['id'])) {
    echo json_encode([
        "success" => false,
        "message" => "ID manquant"
    ]);
    exit;
}

$presentationId = intval($data['id']);

try {
    require_once 'db_connect.php';
    $conn = new mysqli($servername, $username, $password, $dbname);
    
    $conn->begin_transaction();

    // slides
    $stmt = $conn->prepare("DELETE FROM slides WHERE idpresentation = ?");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();

    // cover
    $stmt = $conn->prepare("DELETE FROM page_garde WHERE id_presentation = ?");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();

    // presentation
    $stmt = $conn->prepare("DELETE FROM presentations WHERE id = ?");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();

    $conn->commit();

    echo json_encode([
        "success" => true
    ]);

} catch (Exception $e) {
    $conn->rollback();

    echo json_encode([
        "success" => false,
        "message" => "Erreur serveur"
    ]);
}