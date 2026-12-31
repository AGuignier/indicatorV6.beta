<?php
/*
header('Content-Type: application/json');
require_once 'db_connect.php';

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !isset($data['id']) || !isset($data['nom'])) {
    echo json_encode(['error' => 'Données manquantes.']);
    exit;
}

$presentationId = $data['id'];
$nom = $data['nom'];

$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    die(json_encode(['error' => "Échec de la connexion : " . $conn->connect_error]));
}

$conn->begin_transaction();

try {
    // Mettre à jour le nom de la présentation
    $sql = "UPDATE presentation SET nom = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $nom, $presentationId);
    $stmt->execute();
    $stmt->close();

    // Ici, tu peux aussi mettre à jour les slides si nécessaire
    // Exemple : updateSlides($conn, $presentationId, $data['slides']);

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Présentation mise à jour.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => 'Erreur : ' . $e->getMessage()]);
}

$conn->close();

*/
header('Content-Type: application/json');

//error_reporting(0);
//ini_set('display_errors', 0);

// Récupérer les données JSON
$json = file_get_contents('php://input');
$data = json_decode($json, true);

error_log("Début du script update_presentation.php");
error_log("Données reçues: " . $json);

if (!$data || !isset($data['id']) || !isset($data['nom']) || !isset($data['parties'])) {
    echo json_encode(['error' => 'Données manquantes.']);
    exit;
}

require_once 'db_connect.php';
$conn = new mysqli($servername, $username, $password, $dbname);

if ($conn->connect_error) {
    echo json_encode(['error' => "Échec de la connexion : " . $conn->connect_error]);
    exit;
}

$conn->begin_transaction();

try {
    $presentationId = $data['id'];
    $presentationName = $data['nom'];
    $parts = $data['parties'];

    // 1. Mettre à jour le nom de la présentation
    $sql = "UPDATE presentations SET nom = ? WHERE id = ?";
    $stmt = $conn->prepare($sql);
    $stmt->bind_param("si", $presentationName, $presentationId);
    $stmt->execute();
    $stmt->close();

    // 2. Supprimer TOUTES les anciennes pages de garde de cette présentation
    $conn->query("DELETE FROM page_garde WHERE id_presentation = $presentationId");

    $hasAnalysisColumn = $conn->query("SHOW COLUMNS FROM slides LIKE 'id_analyse'")->num_rows > 0;
    $deleteSlidesSql = $hasAnalysisColumn
        ? "DELETE FROM slides WHERE idpresentation = ? AND id_analyse IS NULL"
        : "DELETE FROM slides WHERE idpresentation = ?";
    $stmt = $conn->prepare($deleteSlidesSql);
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();
    $stmt->close();


    // 4. Insérer les nouvelles pages de garde et slides
    foreach ($parts as $part) {
        $partNumber = $part['numero']; // Utilise 'numero' comme partie_id

            // 4.1. Gérer la page de garde de la partie
            if (isset($part['cover']) && $part['cover']) {
                $cover = $part['cover'];
                $sql = "INSERT INTO page_garde
                        (id, id_presentation, partie, titre, sous_titre, auteur, date, image_url)
                        VALUES (?, ?, ?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Erreur de préparation (insert slides): " . $conn->error);
                }

                    // ✅ Stocker chaque valeur dans une variable
                $coverId = $cover['id'] !== null ? (int)$cover['id'] : null;
                $coverTitle = $cover['titre'] ?? null;
                $coverSubtitle = $cover['sous_titre'] ?? null;
                $coverAuthor = $cover['auteur'] ?? null;
                $coverDate = $cover['date'] ?? null;
                $coverImageUrl = $cover['image_url'] ?? null;

                $stmt->bind_param(
                    "iissssss",
                    $coverId,
                    $presentationId,
                    $partNumber,
                    $coverTitle,      // ✅ Variable au lieu de $cover['titre']
                    $coverSubtitle,
                    $coverAuthor,
                    $coverDate,
                    $coverImageUrl
                );

                $stmt->execute();
                $stmt->close();
            }
    }

        
        // 4.2. Gérer les slides de la partie
        if (isset($part['slides']) && !empty($part['slides'])) {
            foreach ($part['slides'] as $slide) {
                $sql = "INSERT INTO slides
                        (id, idpresentation, partie, titre, idgraphe, ordre)
                        VALUES (?, ?, ?, ?, ?, ?)";
                $stmt = $conn->prepare($sql);
                if (!$stmt) {
                    throw new Exception("Erreur de préparation (insert slides): " . $conn->error);
                }

                // ✅ Gérer les IDs null (la base générera un nouvel ID)
                $slideId = $slide['id'] !== null ? (int)$slide['id'] : null;
                $idGraphe = $slide['idgraphe'] !== null ? (int)$slide['idgraphe'] : null;
                $slideTitre = $slide['titre'] ?? null;
                $slideOrdre = $slide['ordre'] ?? 0;
                $stmt->bind_param(
                    "iissii",
                    $slideId,
                    $presentationId,
                    $partNumber,
                    $slideTitre,
                    $idGraphe,
                    $slideOrdre
                );
                if (!$stmt->execute()) {
                    throw new Exception("Erreur d'exécution (insert slides): " . $stmt->error);
                }
                $stmt->close();
            }
        }
    

    $conn->commit();
    echo json_encode(['success' => true, 'message' => 'Présentation mise à jour avec succès.']);

} catch (Exception $e) {
    $conn->rollback();
    echo json_encode(['error' => 'Erreur : ' . $e->getMessage()]);
}

$conn->close();
?>