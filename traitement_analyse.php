<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';
require_once __DIR__ . '/analyse_service.php';

$userId = analyseRequirePageUser();
$id = (int) ($_POST['id'] ?? 0);
$destination = $id > 0 ? 'analyse.php?id=' . $id : 'analyse.php';

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    header('Location: ' . $destination);
    exit();
}
if (!analyseCsrfIsValid()) {
    http_response_code(403);
    exit('Jeton CSRF invalide.');
}

try {
    $input = analyseValidateInput($_POST);
    if ($id > 0) {
        analyseFindAnalysis($id, $userId);
    }
    $generated = analyseGenerateAnalysis($input['donnees'], $input['question']);
    $savedId = analyseSaveAnalysis($userId, $id > 0 ? $id : null, array_merge($input, $generated));
    analyseSetFlash('success', $id > 0 ? 'Analyse modifiée.' : 'Analyse créée.');
    header('Location: voir_analyse.php?id=' . $savedId);
    exit();
} catch (InvalidArgumentException | AnalyseNotFoundException | RuntimeException $error) {
    $values = $_POST;
    unset($values['csrf_token']);
    analyseRememberForm($values);
    analyseSetFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log($error->getMessage());
    $values = $_POST;
    unset($values['csrf_token']);
    analyseRememberForm($values);
    analyseSetFlash('error', 'Erreur lors de la génération de l’analyse. Vérifiez la configuration du serveur puis réessayez.');
}
header('Location: ' . $destination);
exit();
