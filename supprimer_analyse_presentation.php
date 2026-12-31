<?php
declare(strict_types=1);

require_once __DIR__ . '/presentation_repository.php';

$userId = analyseRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    analyseJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
analyseVerifyCsrf();

try {
    presentationAnalysisDelete(
        $userId,
        (int) ($_POST['id_presentation'] ?? 0),
        (int) ($_POST['id_slide'] ?? 0)
    );
    analyseJsonResponse(['success' => true]);
} catch (AnalyseNotFoundException $error) {
    analyseJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log('Suppression analyse présentation: ' . $error->getMessage());
    analyseJsonResponse(['success' => false, 'message' => 'Impossible de supprimer ce slide d’analyse.'], 500);
}
