<?php
declare(strict_types=1);

if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit();
}

require_once __DIR__ . '/flux_collector.php';

try {
    $results = fluxCollectDue();
    foreach ($results as $result) {
        $label = 'Flux #' . $result['id'] . ' ' . $result['nom'] . ' : ' . $result['statut'];
        if ($result['version'] !== null) {
            $label .= ' (version ' . $result['version'] . ')';
        }
        if ($result['erreur'] !== null) {
            $label .= ' - ' . $result['erreur'];
        }
        echo $label . PHP_EOL;
    }
    echo count($results) . ' collecte(s) traitée(s).' . PHP_EOL;
    exit(empty($results) || count(array_filter($results, static fn(array $result): bool => $result['statut'] === 'succes')) === count($results) ? 0 : 1);
} catch (Throwable $error) {
    fwrite(STDERR, 'Erreur du planificateur Flux : ' . $error->getMessage() . PHP_EOL);
    exit(1);
}
