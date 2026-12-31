<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_bootstrap.php';

$userId = fluxRequireApiUser();
$versionId = (int) ($_GET['id'] ?? 0);

try {
    $version = fluxFindVersion($versionId, $userId);
    $columns = json_decode((string) $version['colonnes'], true);
    $rows = json_decode((string) $version['donnees'], true);
    if (!is_array($columns) || !is_array($rows)) {
        throw new RuntimeException('Jeu de données JSON invalide.');
    }
    $limit = 500;
    fluxJsonResponse([
        'success' => true,
        'version' => (int) $version['version'],
        'nom_fichier' => $version['nom_fichier'],
        'nom_flux' => $version['nom_flux'],
        'colonnes' => array_values($columns),
        'lignes' => array_slice(array_values($rows), 0, $limit),
        'total' => count($rows),
        'retournees' => min(count($rows), $limit),
    ]);
} catch (FluxNotFoundException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Impossible de charger les données de cette version.'], 500);
}
