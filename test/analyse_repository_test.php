<?php
declare(strict_types=1);

require_once __DIR__ . '/../presentation_repository.php';

$databaseName = getenv('DB_NAME') ?: '';
if (getenv('ANALYSE_TEST_DATABASE') !== '1' || !str_ends_with($databaseName, '_test')) {
    fwrite(STDERR, 'Test refusé : utilisez ANALYSE_TEST_DATABASE=1 et une base DB_NAME dont le nom se termine par _test.' . PHP_EOL);
    exit(2);
}

$userId = random_int(800000, 899998);
$otherUserId = $userId + 1;
$analysisId = null;
$presentationId = null;
$pdo = database();

function analyseIntegrationSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' : ' . var_export($actual, true));
    }
}

function analyseIntegrationTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$cleanup = static function () use ($pdo, $userId, $otherUserId, &$analysisId, &$presentationId): void {
    if ($presentationId !== null) {
        $pdo->prepare('DELETE FROM slides WHERE idpresentation = ?')->execute([$presentationId]);
        $pdo->prepare('DELETE FROM page_garde WHERE id_presentation = ?')->execute([$presentationId]);
        $pdo->prepare('DELETE FROM utilisateur_presentation WHERE id_presentation = ?')->execute([$presentationId]);
        $pdo->prepare('DELETE FROM presentations WHERE id = ?')->execute([$presentationId]);
    }
    if ($analysisId !== null) {
        $pdo->prepare('DELETE FROM analyses WHERE id = ?')->execute([$analysisId]);
    }
    $pdo->prepare('DELETE FROM analyses WHERE idutilisateur IN (?, ?)')->execute([$userId, $otherUserId]);
    $pdo->prepare('DELETE FROM utilisateurs WHERE id IN (?, ?)')->execute([$userId, $otherUserId]);
};

try {
    $cleanup();
    $statement = $pdo->prepare('INSERT INTO utilisateurs (id, nom, email, mot_de_passe) VALUES (?, ?, ?, ?), (?, ?, ?, ?)');
    $statement->execute([
        $userId, 'Test analyse', 'analyse-' . $userId . '@example.invalid', 'x',
        $otherUserId, 'Autre analyse', 'analyse-' . $otherUserId . '@example.invalid', 'x',
    ]);
    $input = [
        'nom' => 'Analyse intégration',
        'question' => 'Classe les causes',
        'donnees' => "cause;valeur\nA;1\nB;2\n",
        'requete' => 'SELECT * FROM donnees LIMIT 10',
        'resultats' => '[{"cause":"A","total":1}]',
        'contenu_html' => '<h2>Résultats</h2><p>Café <strong>important</strong></p><script>alert(1)</script>',
    ];
    $analysisId = analyseSaveAnalysis($userId, null, $input);
    analyseIntegrationSame('Analyse intégration', analyseFindAnalysis($analysisId, $userId)['nom'], 'Création analyse');
    analyseIntegrationSame(1, count(analyseListAnalyses($userId)), 'Liste analyse');
    analyseIntegrationTrue(!str_contains(analyseFindAnalysis($analysisId, $userId)['contenu_html'], '<script'), 'HTML non assaini en base');

    $refused = false;
    try {
        analyseFindAnalysis($analysisId, $otherUserId);
    } catch (AnalyseNotFoundException $error) {
        $refused = true;
    }
    analyseIntegrationTrue($refused, 'Lecture analyse sans propriété');

    $input['nom'] = 'Analyse modifiée';
    analyseSaveAnalysis($userId, $analysisId, $input);
    analyseIntegrationSame('Analyse modifiée', analyseFindAnalysis($analysisId, $userId)['nom'], 'Modification analyse');

    $first = presentationAnalysisInsert($userId, $analysisId, null, 'Présentation intégration');
    $presentationId = $first['presentation_id'];
    $second = presentationAnalysisInsert($userId, $analysisId, $presentationId, '', 1);
    analyseIntegrationSame($presentationId, $second['presentation_id'], 'Insertion dans présentation existante');
    $slides = presentationAnalysisList($userId, $presentationId);
    analyseIntegrationSame(2, count($slides), 'Nombre de slides analyse');
    analyseIntegrationTrue(str_contains($slides[0]['contenu_texte'], 'Café important'), 'Texte du slide absent');

    $refused = false;
    try {
        presentationAnalysisInsert($otherUserId, $analysisId, $presentationId);
    } catch (AnalyseNotFoundException $error) {
        $refused = true;
    }
    analyseIntegrationTrue($refused, 'Insertion sans propriété analyse');
    analyseIntegrationSame(2, count(presentationAnalysisList($userId, $presentationId)), 'Transaction après refus');

    analyseDeleteAnalysis($analysisId, $userId);
    $analysisId = null;
    analyseIntegrationSame(2, count(presentationAnalysisList($userId, $presentationId)), 'Snapshot après suppression source');
    presentationAnalysisDelete($userId, $presentationId, $slides[0]['id']);
    analyseIntegrationSame(1, count(presentationAnalysisList($userId, $presentationId)), 'Suppression slide');

    echo 'Test repository Analyses et présentations réussi.' . PHP_EOL;
} finally {
    $cleanup();
}
