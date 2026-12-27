<?php
// save_theme.php
header('Content-Type: application/json; charset=utf-8');

// Désactiver l'affichage des erreurs à l'écran pour éviter de corrompre le JSON, mais les intercepter
ini_set('display_errors', 0);
error_reporting(E_ALL);

require_once 'db_connect.php';

// Vérification de la variable de connexion issue de db_connect.php
if (!isset($conn) || !($conn instanceof mysqli)) {
    echo json_encode(['success' => false, 'error' => 'La variable de connexion $conn est introuvable ou n est pas une instance MySQLi valide.']);
    exit;
}

$json = file_get_contents('php://input');
$data = json_decode($json, true);

if (!$data || empty($data['nom'])) {
    echo json_encode(['success' => false, 'error' => 'Données reçues vides ou nom du thème absent.']);
    exit;
}

// Nettoyage et assignation des valeurs par défaut
$nom = $data['nom'];
$pg_titre_police = $data['pg_titre_police'] ?? 'Arial';
$pg_titre_taille = !empty($data['pg_titre_taille']) ? intval($data['pg_titre_taille']) : 32;
$pg_titre_couleur = $data['pg_titre_couleur'] ?? '#1E3A5F';
$pg_soustitre_police = $data['pg_soustitre_police'] ?? 'Arial';
$pg_soustitre_taille = !empty($data['pg_soustitre_taille']) ? intval($data['pg_soustitre_taille']) : 20;
$pg_soustitre_couleur = $data['pg_soustitre_couleur'] ?? '#4A5568';
$pg_fond_couleur = $data['pg_fond_couleur'] ?? '#FFFFFF';
$pg_fond_image = $data['pg_fond_image'] ?? '';
$sl_bandeau_couleur = $data['sl_bandeau_couleur'] ?? '#1E3A5F';
$sl_centre_couleur = $data['sl_centre_couleur'] ?? '#FFFFFF';
$sl_titre_police = $data['sl_titre_police'] ?? 'Arial';
$sl_titre_taille = !empty($data['sl_titre_taille']) ? intval($data['sl_titre_taille']) : 26;
$sl_titre_couleur = $data['sl_titre_couleur'] ?? '#FFFFFF';
$sl_commentaire_police = $data['sl_commentaire_police'] ?? 'Arial';
$sl_commentaire_taille = !empty($data['sl_commentaire_taille']) ? intval($data['sl_commentaire_taille']) : 16;
$sl_commentaire_couleur = $data['sl_commentaire_couleur'] ?? '#2D3748';
$sl_pied_police = $data['sl_pied_police'] ?? 'Arial';
$sl_pied_taille = !empty($data['sl_pied_taille']) ? intval($data['sl_pied_taille']) : 12;
$sl_pied_couleur = $data['sl_pied_couleur'] ?? '#718096';

if (!empty($data['id'])) {
    // Mode UPDATE
    $id = intval($data['id']);
    $sql = "UPDATE themes SET 
                nom = ?,
                pg_titre_police = ?,
                pg_titre_taille = ?,
                pg_titre_couleur = ?,
                pg_soustitre_police = ?,
                pg_soustitre_taille = ?,
                pg_soustitre_couleur = ?,
                pg_fond_couleur = ?,
                pg_fond_image = ?,
                sl_bandeau_couleur = ?,
                sl_centre_couleur = ?,
                sl_titre_police = ?,
                sl_titre_taille = ?,
                sl_titre_couleur = ?,
                sl_commentaire_police = ?,
                sl_commentaire_taille = ?,
                sl_commentaire_couleur = ?,
                sl_pied_police = ?,
                sl_pied_taille = ?,
                sl_pied_couleur = ?
            WHERE id = ?";
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Erreur de préparation UPDATE : ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("ssisssssssssssssssiii", 
        $nom, $pg_titre_police, $pg_titre_taille, $pg_titre_couleur,
        $pg_soustitre_police, $pg_soustitre_taille, $pg_soustitre_couleur,
        $pg_fond_couleur, $pg_fond_image, $sl_bandeau_couleur, $sl_centre_couleur,
        $sl_titre_police, $sl_titre_taille, $sl_titre_couleur,
        $sl_commentaire_police, $sl_commentaire_taille, $sl_commentaire_couleur,
        $sl_pied_police, $sl_pied_taille, $sl_pied_couleur,
        $id
    );
} else {
    // Mode INSERT
    $sql = "INSERT INTO themes (
                nom, pg_titre_police, pg_titre_taille, pg_titre_couleur, 
                pg_soustitre_police, pg_soustitre_taille, pg_soustitre_couleur, 
                pg_fond_couleur, pg_fond_image, sl_bandeau_couleur, sl_centre_couleur, 
                sl_titre_police, sl_titre_taille, sl_titre_couleur, 
                sl_commentaire_police, sl_commentaire_taille, sl_commentaire_couleur, 
                sl_pied_police, sl_pied_taille, sl_pied_couleur
            ) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)";
            
    $stmt = $conn->prepare($sql);
    if (!$stmt) {
        echo json_encode(['success' => false, 'error' => 'Erreur de préparation INSERT : ' . $conn->error]);
        exit;
    }
    
    $stmt->bind_param("ssisssssssssssssssii", 
        $nom, $pg_titre_police, $pg_titre_taille, $pg_titre_couleur,
        $pg_soustitre_police, $pg_soustitre_taille, $pg_soustitre_couleur,
        $pg_fond_couleur, $pg_fond_image, $sl_bandeau_couleur, $sl_centre_couleur,
        $sl_titre_police, $sl_titre_taille, $sl_titre_couleur,
        $sl_commentaire_police, $sl_commentaire_taille, $sl_commentaire_couleur,
        $sl_pied_police, $sl_pied_taille, $sl_pied_couleur
    );
}

if ($stmt->execute()) {
  json_encode(['success' => false, 'error' => "La variable de connexion \$conn est introuvable ou n'est pas une instance MySQLi valide."]);
} else {
   json_encode(['success' => false, 'error' => "Erreur lors de l'exécution SQL : " . $stmt->error]);
}

$stmt->close();
$conn->close();
?>