<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';
require_once __DIR__ . '/flux_validation.php';

$userId = fluxRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    fluxJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
fluxVerifyCsrf();

try {
    $fluxId = (int) ($_POST['idflux'] ?? 0);
    $flux = fluxFindFlux($fluxId, $userId);
    if ($flux['type'] !== 'manuel') {
        throw new InvalidArgumentException('Les versions des flux SFTP et SQL sont créées par la collecte planifiée.');
    }
    $file = fluxReadUploadedFile($_FILES['fichier'] ?? []);
    $result = fluxAddVersion(
        $fluxId,
        $userId,
        'manuel',
        $file['nom_fichier'],
        $file['donnees']['contenu'],
        $file['donnees']
    );
    fluxJsonResponse([
        'success' => true,
        'message' => 'Version ' . $result['version'] . ' ajoutée.',
        'id' => $result['id'],
        'version' => $result['version'],
    ], 201);
} catch (FluxNotFoundException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (InvalidArgumentException $error) {
    fluxJsonResponse(['success' => false, 'message' => $error->getMessage()], 422);
} catch (Throwable $error) {
    error_log($error->getMessage());
    fluxJsonResponse(['success' => false, 'message' => 'Erreur lors de l’ajout de la version.'], 500);
}
