<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';

$userId = fluxRequireApiUser();
$fluxId = (int) ($_GET['id'] ?? 0);

try {
    $flux = fluxFindFlux($fluxId, $userId);
    $versions = fluxListVersions($fluxId, $userId);
    fluxJsonResponse([
        'success' => true,
        'flux' => [
            'id' => (int) $flux['id'],
            'nom' => $flux['nom'],
            'type' => $flux['type'],
        ],
        'versions' => array_map(static fn(array $version): array => [
            'id' => (int) $version['id'],
            'version' => (int) $version['version'],
            'nom_fichier' => $version['nom_fichier'],
            'type_contenu' => $version['type_contenu'],
            'nombre_lignes' => (int) $version['nombre_lignes'],
            'source' => $version['source'],
            'date_creation' => $version['date_creation'],
        ], $versions),
    ]);
} catch (FluxNotFoundException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Impossible de charger les versions.'], 500);
}
