<?php
session_start();
ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json');

// ✅ Activer les exceptions mysqli : une erreur SQL arrêtera vraiment le script
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || !isset($data['nom'], $data['slides'], $data['covers'])) {
    http_response_code(400);
    echo json_encode(['error' => 'Données manquantes. Reçu : ' . substr($json, 0, 200)]);
    exit;
}

$nom = trim($data['nom']);
$slides = $data['slides'];
$covers = $data['covers'];

require_once 'db_connect.php';
$conn = new mysqli($servername, $username, $password, $dbname);
$conn->set_charset('utf8mb4');

try {
    $conn->begin_transaction();

    // 1. Présentation
    $stmt = $conn->prepare("INSERT INTO presentations (nom, date_creation) VALUES (?, NOW())");
    $stmt->bind_param("s", $nom);
    $stmt->execute();
    $presentationId = $stmt->insert_id;
    $stmt->close();

    $idUtilisateur = (int)($_SESSION['user_id'] ?? 0);
    if ($idUtilisateur > 0) {
        $stmt = $conn->prepare("INSERT IGNORE INTO utilisateur_presentation (id_utilisateur, id_presentation) VALUES (?, ?)");
        $stmt->bind_param("ii", $idUtilisateur, $presentationId);
        $stmt->execute();
        $stmt->close();
    }

    // 2. Slides — bind UNE fois avant la boucle (bind_param lie par référence)
    $stmt = $conn->prepare("INSERT INTO slides (idpresentation, idgraphe, titre, ordre, partie, commentaire) VALUES (?, ?, ?, ?, ?, ?)");
    $id_graphe = null; $titre = ''; $ordre = 0; $partie = 0; $commentaire = '';
    $stmt->bind_param("iisiis", $presentationId, $id_graphe, $titre, $ordre, $partie, $commentaire);
    foreach ($slides as $index => $slide) {
        $id_graphe   = $slide['id_graphe'] ?? null;
        $titre       = $slide['titre'] ?? '';
        $ordre       = $index + 1;
        $partie      = (int)($slide['partie'] ?? 0);
        $commentaire = $slide['commentaire'] ?? '';
        $stmt->execute();
    }
    $stmt->close();

    // 3. Pages de garde
    $stmt = $conn->prepare("INSERT INTO page_garde (id_presentation, partie, titre, sous_titre, auteur, date, image_url) VALUES (?, ?, ?, ?, ?, ?, ?)");
    $p_partie = 0; $p_titre = ''; $p_sous = ''; $p_auteur = ''; $p_date = null; $p_image = null;
    $stmt->bind_param("iisssss", $presentationId, $p_partie, $p_titre, $p_sous, $p_auteur, $p_date, $p_image);
    foreach ($covers as $cover) {
        $p_partie = (int)($cover['partie_id'] ?? 0);
        $p_titre  = $cover['titre'] ?? '';
        $p_sous   = $cover['sous_titre'] ?? '';
        $p_auteur = $cover['auteur'] ?? '';
        $p_date   = !empty($cover['date']) ? $cover['date'] : null; // ⚠️ date vide → null, pas ''
        $p_image  = $cover['image'] ?? null;
        $stmt->execute();
    }
    $stmt->close();

    $conn->commit();
    echo json_encode(['success' => true, 'presentationId' => $presentationId]);

} catch (Throwable $e) {
    $conn->rollback();
    http_response_code(500);
    echo json_encode(['error' => $e->getMessage()]);
}
$conn->close();
?>