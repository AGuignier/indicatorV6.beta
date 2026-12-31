<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_bootstrap.php';

$userId = fluxRequireApiUser();

try {
    $statement = database()->prepare(
        'SELECT f.id, f.nom, f.type,
                (SELECT COUNT(*) FROM flux_versions v WHERE v.idflux = f.id) AS nb_versions,
                (SELECT v.id FROM flux_versions v WHERE v.idflux = f.id ORDER BY v.version DESC LIMIT 1) AS latest_version_id,
                (SELECT v.version FROM flux_versions v WHERE v.idflux = f.id ORDER BY v.version DESC LIMIT 1) AS latest_version,
                (SELECT v.date_creation FROM flux_versions v WHERE v.idflux = f.id ORDER BY v.version DESC LIMIT 1) AS latest_date
         FROM flux f
         WHERE f.idutilisateur = :idutilisateur
         ORDER BY f.nom, f.id'
    );
    $statement->execute(['idutilisateur' => $userId]);
    $rows = $statement->fetchAll();

    fluxJsonResponse([
        'success' => true,
        'flux' => array_map(static fn(array $row): array => [
            'id' => (int) $row['id'],
            'nom' => $row['nom'],
            'type' => $row['type'],
            'nb_versions' => (int) $row['nb_versions'],
            'latest_version_id' => $row['latest_version_id'] !== null ? (int) $row['latest_version_id'] : null,
            'latest_version' => $row['latest_version'] !== null ? (int) $row['latest_version'] : null,
            'latest_date' => $row['latest_date'],
        ], $rows),
    ]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Impossible de charger les flux.'], 500);
}
