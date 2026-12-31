<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'GET') {
    analyseJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}

try {
    analyseJsonResponse(['success' => true, 'analyses' => analyseListAnalyses($userId)]);
} catch (Throwable $error) {
    error_log($error->getMessage());
    analyseJsonResponse(['success' => false, 'message' => 'Impossible de charger les analyses. Vérifiez la migration sql/create_analyses.sql.'], 500);
}
