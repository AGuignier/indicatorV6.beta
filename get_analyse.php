<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    analyseJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

try {
    $analysis = analyseFindAnalysis((int) ($_GET['id'] ?? 0), $userId);
    analyseJsonResponse([
        'success' => true,
        'analyse' => [
            'id' => (int) $analysis['id'],
            'nom' => (string) $analysis['nom'],
            'question' => (string) $analysis['question'],
            'contenu_html' => analyseSanitizeHtml((string) $analysis['contenu_html']),
            'date_modification' => (string) $analysis['date_modification'],
        ],
    ]);
} catch (AnalyseNotFoundException $error) {
    analyseJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
} catch (Throwable $error) {
    error_log($error->getMessage());
    analyseJsonResponse(['success' => false, 'message' => 'Impossible de charger l’analyse.'], 500);
}
