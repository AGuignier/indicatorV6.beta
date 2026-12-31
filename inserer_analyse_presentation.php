<?php
declare(strict_types=1);

require_once __DIR__ . '/presentation_repository.php';

$userId = analyseRequireApiUser();
if (($_SERVER['REQUEST_METHOD'] ?? 'GET') !== 'POST') {
    analyseJsonResponse(['success' => false, 'message' => 'Méthode non autorisée.'], 405);
}
analyseVerifyCsrf();

$analysisId = (int) ($_POST['id_analyse'] ?? 0);
$presentationId = (int) ($_POST['id_presentation'] ?? 0);
$presentationName = trim((string) ($_POST['nom_presentation'] ?? ''));
$partie = max(1, (int) ($_POST['partie'] ?? 1));
$wantsJson = str_contains(strtolower((string) ($_SERVER['HTTP_ACCEPT'] ?? '')), 'application/json');

try {
    $result = presentationAnalysisInsert(
        $userId,
        $analysisId,
        $presentationId > 0 ? $presentationId : null,
        $presentationName,
        $partie
    );
    if ($wantsJson) {
        analyseJsonResponse(['success' => true] + $result);
    }
    analyseSetFlash('success', 'Analyse insérée dans la présentation. Enregistrez la présentation pour conserver les autres modifications.');
    $createdQuery = !empty($result['created']) ? '&nouvelle_presentation=1' : '';
    header('Location: creerPresentation.php?id=' . $result['presentation_id'] . '&analyse_inseree=1' . $createdQuery);
    exit();
} catch (AnalyseNotFoundException $error) {
    if ($wantsJson) {
        analyseJsonResponse(['success' => false, 'message' => $error->getMessage()], 404);
    }
    analyseSetFlash('error', $error->getMessage());
} catch (InvalidArgumentException $error) {
    if ($wantsJson) {
        analyseJsonResponse(['success' => false, 'message' => $error->getMessage()], 422);
    }
    analyseSetFlash('error', $error->getMessage());
} catch (Throwable $error) {
    error_log('Insertion analyse présentation: ' . $error->getMessage());
    if ($wantsJson) {
        analyseJsonResponse(['success' => false, 'message' => 'Impossible d’insérer l’analyse dans la présentation.'], 500);
    }
    analyseSetFlash('error', 'Impossible d’insérer l’analyse dans la présentation.');
}

header('Location: voir_analyse.php?id=' . $analysisId);
exit();
