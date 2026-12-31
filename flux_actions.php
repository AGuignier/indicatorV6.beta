<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';
require_once __DIR__ . '/flux_validation.php';

$userId = fluxRequirePageUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    http_response_code(405);
    exit('Méthode non autorisée.');
}
fluxVerifyCsrf();

$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);

try {
    if ($action !== 'delete' || $id <= 0) {
        throw new InvalidArgumentException('Action invalide.');
    }
    fluxDeleteFlux($id, $userId);
    fluxSetFlash('success', 'Le flux et ses versions ont été supprimés.');
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxSetFlash('error', $error instanceof InvalidArgumentException || $error instanceof FluxNotFoundException
        ? $error->getMessage()
        : 'Erreur lors de la suppression du flux.');
}

header('Location: mesflux.php');
exit();
