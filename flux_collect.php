<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_collector.php';

$userId = fluxRequirePageUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
fluxVerifyCsrf();

$id = (int) ($_POST['id'] ?? 0);
try {
    if ($id <= 0) {
        throw new InvalidArgumentException('Flux invalide.');
    }
    $result = fluxCollectNow($id, $userId);
    if ($result['success']) {
        fluxSetFlash('success', 'Collecte terminée : version ' . $result['version'] . ' créée.');
    } else {
        fluxSetFlash('error', 'Collecte impossible : ' . $result['message']);
    }
} catch (InvalidArgumentException | FluxNotFoundException | FluxConfigurationException $error) {
    fluxSetFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxSetFlash('error', 'Erreur lors de la collecte du flux.');
}

header('Location: mesflux.php');
exit();
