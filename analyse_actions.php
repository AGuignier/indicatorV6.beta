<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequirePageUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: mesanalyse.php');
    exit();
}
if (!analyseCsrfIsValid()) {
    http_response_code(403);
    exit('Jeton CSRF invalide.');
}

try {
    if (($_POST['action'] ?? '') !== 'delete') {
        throw new InvalidArgumentException('Action invalide.');
    }
    analyseDeleteAnalysis((int) ($_POST['id'] ?? 0), $userId);
    analyseSetFlash('success', 'Analyse supprimée.');
} catch (AnalyseNotFoundException | InvalidArgumentException $error) {
    analyseSetFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log($error->getMessage());
    analyseSetFlash('error', 'Erreur lors de la suppression de l’analyse.');
}
header('Location: mesanalyse.php');
exit();
