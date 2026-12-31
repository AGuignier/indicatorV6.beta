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

$action = (string) ($_POST['action'] ?? '');
$id = (int) ($_POST['id'] ?? 0);
$destination = $action === 'save_html' && $id > 0 ? 'voir_analyse.php?id=' . $id : 'mesanalyse.php';

try {
    if ($action === 'delete') {
        analyseDeleteAnalysis($id, $userId);
        analyseSetFlash('success', 'Analyse supprimée.');
    } elseif ($action === 'save_html') {
        $analysis = analyseFindAnalysis($id, $userId);
        analyseSaveAnalysis($userId, $id, array_merge($analysis, [
            'contenu_html' => (string) ($_POST['contenu_html'] ?? ''),
        ]));
        analyseSetFlash('success', 'Texte HTML de l’analyse enregistré.');
    } else {
        throw new InvalidArgumentException('Action invalide.');
    }
} catch (AnalyseNotFoundException | InvalidArgumentException $error) {
    analyseSetFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log($error->getMessage());
    analyseSetFlash('error', $action === 'delete'
        ? 'Erreur lors de la suppression de l’analyse.'
        : 'Erreur lors de l’enregistrement de l’analyse.');
}
header('Location: ' . $destination);
exit();
