<?php
// save_presentation.php
session_start();

ini_set('display_errors', 1);
error_reporting(E_ALL);

header('Content-Type: application/json; charset=utf-8');
mysqli_report(MYSQLI_REPORT_ERROR | MYSQLI_REPORT_STRICT);

require_once 'db_connect.php';

try {
    $conn = new mysqli($servername, $username, $password, $dbname);
    $conn->set_charset('utf8mb4');

    $nomPresentation = $_POST['nom'] ?? 'Sans titre';
    $slides = $_POST['slides'] ?? [];
    $covers = $_POST['covers'] ?? [];
    $idUtilisateur = $_SESSION['user_id'] ?? $_SESSION['id_utilisateur'] ?? null;
    
    // Si id_presentation est fourni, on passe en mode MODIFICATION
    $presentationId = isset($_POST['id_presentation']) ? (int)$_POST['id_presentation'] : null;

    $conn->begin_transaction();

    if ($presentationId) {
        // --- MODE MODIFICATION ---
        // 1. Mettre à jour le nom
        $stmt = $conn->prepare("UPDATE presentations SET nom = ? WHERE id = ?");
        $stmt->bind_param("si", $nomPresentation, $presentationId);
        $stmt->execute();
        $stmt->close();

        // 2. Nettoyer l'ancienne structure (Suppression propre des slides et covers reliés)
        $hasAnalysisColumn = $conn->query("SHOW COLUMNS FROM slides LIKE 'id_analyse'")->num_rows > 0;
        $deleteSlidesSql = $hasAnalysisColumn
            ? "DELETE FROM slides WHERE idpresentation = ? AND id_analyse IS NULL"
            : "DELETE FROM slides WHERE idpresentation = ?";
        $stmt = $conn->prepare($deleteSlidesSql);
        $stmt->bind_param("i", $presentationId);
        $stmt->execute();
        $stmt->close();

        $stmt = $conn->prepare("DELETE FROM page_garde WHERE id_presentation = ?");
        $stmt->bind_param("i", $presentationId);
        $stmt->execute();
        $stmt->close();

    } else {
        // --- MODE CRÉATION ---
        $stmt = $conn->prepare("INSERT INTO presentations (nom, date_creation) VALUES (?, CURDATE())");
        $stmt->bind_param("s", $nomPresentation);
        $stmt->execute();
        $presentationId = (int)$stmt->insert_id;
        $stmt->close();

        // Association utilisateur
        if ($idUtilisateur) {
            $stmt = $conn->prepare("INSERT IGNORE INTO utilisateur_presentation (id_utilisateur, id_presentation) VALUES (?, ?)");
            $stmt->bind_param("ii", $idUtilisateur, $presentationId);
            $stmt->execute();
            $stmt->close();
        }
    }

    // 3. Insertion des Slides (identique pour création ou après nettoyage de modification)
    if (!empty($slides)) {
        $stmt = $conn->prepare(
            "INSERT INTO slides (idpresentation, idgraphe, titre, ordre, partie, commentaire)
             VALUES (?, ?, ?, ?, ?, ?)"
        );
        $id_graphe = null; $titre = ''; $ordre = 0; $partie = 0; $commentaire = '';
        $stmt->bind_param("issiis", $presentationId, $id_graphe, $titre, $ordre, $partie, $commentaire);

        foreach ($slides as $index => $slide) {
            $id_graphe   = (!empty($slide['id_graphe'])) ? (int)$slide['id_graphe'] : null;
            $titre       = (string)($slide['titre'] ?? '');
            $ordre       = $index + 1; 
            $partie      = (int)($slide['partie'] ?? 1);
            $commentaire = (string)($slide['commentaire'] ?? '');
            $stmt->execute();
        }
        $stmt->close();
    }

    // 4. Insertion des Pages de garde (Covers)
    if (!empty($covers)) {
        $stmt = $conn->prepare(
            "INSERT INTO page_garde (id_presentation, partie, titre, sous_titre, auteur, date, image_url)
             VALUES (?, ?, ?, ?, ?, ?, ?)"
        );
        $p_partie = 0; $p_titre = ''; $p_sous = ''; $p_auteur = ''; $p_date = null; $p_image = null;
        $stmt->bind_param("iisssss", $presentationId, $p_partie, $p_titre, $p_sous, $p_auteur, $p_date, $p_image);

        foreach ($covers as $cover) {
            $p_partie = (int)($cover['partie_id'] ?? 1);
            $p_titre  = (string)($cover['titre'] ?? '');
            $p_sous   = (string)($cover['sous_titre'] ?? '');
            $p_auteur = (string)($cover['auteur'] ?? '');
            $p_date   = !empty($cover['date']) ? $cover['date'] : null;
            $p_image  = traiterImageDeCouverture($cover['image'] ?? null, $presentationId);
            $stmt->execute();
        }
        $stmt->close();
    }

    $conn->commit();
    $conn->close();

    echo json_encode([
        'success'        => true,
        'presentationId' => $presentationId,
        'nb_slides'      => count($slides),
        'nb_pages_garde' => count($covers),
    ]);

} catch (Throwable $e) {
    if (isset($conn) && $conn->ping()) {
        $conn->rollback();
        $conn->close();
    }
    http_response_code(500);
    echo json_encode(['success' => false, 'error' => $e->getMessage()]);
}

function traiterImageDeCouverture(?string $image, int $presentationId): ?string {
    if (empty($image)) return null;
    if (!preg_match('#^data:image/(png|jpe?g|gif|webp);base64,#i', $image, $m)) {
        return $image;
    }
    $ext = strtolower($m[1]);
    if ($ext === 'jpeg') $ext = 'jpg';
    $bin = base64_decode(substr($image, strpos($image, ',') + 1), true);
    if ($bin === false) return null;
    $dir = __DIR__ . '/uploads/covers';
    if (!is_dir($dir) && !mkdir($dir, 0777, true)) return null;
    $fichier = 'pres_' . $presentationId . '_' . bin2hex(random_bytes(4)) . '.' . $ext;
    if (file_put_contents($dir . '/' . $fichier, $bin) === false) return null;
    return 'uploads/covers/' . $fichier;
}
