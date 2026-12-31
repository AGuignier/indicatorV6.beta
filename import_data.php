<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_bootstrap.php';
require_once __DIR__ . '/flux_data.php';

fluxRequireApiUser();
$method = $_SERVER['REQUEST_METHOD'] ?? 'GET';

if ($method === 'GET') {
    if (($_GET['csrf'] ?? '') === '1') {
        fluxJsonResponse(['success' => true, 'csrf_token' => fluxCsrfToken()]);
    }
    fluxJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
if ($method !== 'POST') {
    fluxJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
fluxVerifyCsrf();

try {
    $file = fluxReadUploadedFile($_FILES['fichier'] ?? []);
    $parsed = $file['donnees'];
    fluxJsonResponse([
        'success' => true,
        'nom_fichier' => $file['nom_fichier'],
        'format' => $parsed['format'],
        'nombre_lignes' => count($parsed['lignes']),
        'data' => fluxRowsToTsv($parsed['colonnes'], $parsed['lignes']),
    ]);
} catch (InvalidArgumentException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log('Import de données: ' . $error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Impossible d’importer ce fichier. Vérifiez son format et les dépendances du serveur.'], 500);
}
