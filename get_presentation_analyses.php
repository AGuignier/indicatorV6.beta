<?php
declare(strict_types=1);

require_once __DIR__ . '/presentation_repository.php';

$userId = analyseRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    analyseJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
$presentationId = (int) ($_GET['id'] ?? $_GET['presentationId'] ?? 0);

try {
    analyseJsonResponse([
        'success' => true,
        'slides' => presentationAnalysisList($userId, $presentationId),
    ]);
} catch (AnalyseNotFoundException $error) {
    analyseJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log('Chargement analyses présentation: ' . $error->getMessage());
    analyseJsonResponse(['success' => false, 'message' => 'Impossible de charger les analyses de la présentation.'], 500);
}
