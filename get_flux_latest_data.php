<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';

$userId = fluxRequireApiUser();
$fluxId = (int) ($_GET['id'] ?? 0);

try {
    $flux = fluxFindFlux($fluxId, $userId);
    $statement = database()->prepare(
        'SELECT * FROM flux_versions WHERE idflux = :idflux ORDER BY version DESC LIMIT 1'
    );
    $statement->execute(['idflux' => $fluxId]);
    $version = $statement->fetch();
    if (!$version) {
        throw new FluxNotFoundException('Ce flux ne contient aucune version de données.');
    }

    $columns = json_decode((string) $version['colonnes'], true);
    $rows = json_decode((string) $version['donnees'], true);
    if (!is_array($columns) || !is_array($rows)) {
        throw new RuntimeException('Jeu de données JSON invalide.');
    }

    fluxJsonResponse([
        'success' => true,
        'id' => (int) $version['id'],
        'version' => (int) $version['version'],
        'nom_flux' => $flux['nom'],
        'nom_fichier' => $version['nom_fichier'],
        'type_contenu' => $version['type_contenu'],
        'date_creation' => $version['date_creation'],
        'nombre_lignes' => count($rows),
        'data' => fluxRowsToTsv(array_values($columns), array_values($rows)),
    ]);
} catch (FluxNotFoundException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Impossible de charger la dernière version du flux.'], 500);
}
