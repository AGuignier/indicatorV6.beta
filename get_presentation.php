<?php
// get_presentation.php
session_start();
header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once 'db_connect.php';

$presentationId = isset($_GET['id']) ? (int)$_GET['id'] : (int)($_GET['presentationId'] ?? 0);

if ($presentationId <= 0) {
    http_response_code(400);
    echo json_encode(['error' => 'ID de présentation invalide ou manquant.']);
    exit;
}

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');

    // 1. Récupérer les infos de la présentation
    $stmt = $conn->prepare("SELECT nom FROM presentations WHERE id = ?");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();
    $resPres = $stmt->get_result()->fetch_assoc();
    $stmt->close();

    if (!$resPres) {
        http_response_code(404);
        echo json_encode(['error' => 'Présentation introuvable.']);
        exit;
    }

    // 2. Récupérer les pages de garde (covers)
    $stmt = $conn->prepare("SELECT partie, titre, sous_titre, auteur, date, image_url FROM page_garde WHERE id_presentation = ? ORDER BY partie ASC");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();
    $resCovers = $stmt->get_result();
    $covers = [];
    while ($row = $resCovers->fetch_assoc()) {
        $covers[] = [
            'partie_id'  => $row['partie'],
            'titre'      => $row['titre'],
            'sousTitre'  => $row['sous_titre'],
            'auteur'     => $row['auteur'],
            'date'       => $row['date'],
            'image'      => $row['image_url']
        ];
    }
    $stmt->close();

    // 3. Récupérer les slides (avec le lien image du graphe associé s'il y en a un)
    $hasAnalysisColumn = $conn->query("SHOW COLUMNS FROM slides LIKE 'id_analyse'")->num_rows > 0;
    $analysisFilter = $hasAnalysisColumn ? "AND s.id_analyse IS NULL" : "";
    $stmt = $conn->prepare("
        SELECT s.idgraphe, s.titre, s.ordre, s.partie, s.commentaire, g.lien_imagegraph 
        FROM slides s 
        LEFT JOIN graphes g ON s.idgraphe = g.id 
        WHERE s.idpresentation = ? 
        $analysisFilter
        ORDER BY s.partie ASC, s.ordre ASC
    ");
    $stmt->bind_param("i", $presentationId);
    $stmt->execute();
    $resSlides = $stmt->get_result();
    $slides = [];
    while ($row = $resSlides->fetch_assoc()) {
        $slides[] = [
            'id_graphe'       => $row['idgraphe'],
            'titre'           => $row['titre'],
            'ordre'           => $row['ordre'],
            'partie'          => $row['partie'],
            'commentaire'     => $row['commentaire'],
            'lien_imagegraph' => $row['lien_imagegraph']
        ];
    }
    $stmt->close();
    $conn->close();

    // Renvoi de la structure complète
    echo json_encode([
        'success' => true,
        'nom'     => $resPres['nom'],
        'covers'  => $covers,
        'slides'  => $slides
    ]);

} catch (Throwable $e) {
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
