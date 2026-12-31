<?php
declare(strict_types=1);

require_once __DIR__ . '/../analyse_repository.php';
require_once __DIR__ . '/../analyse_service.php';

$tests = [];

function analyseTestCase(string $name, callable $test): void
{
    global $tests;
    $tests[] = [$name, $test];
}

function analyseTestSame($expected, $actual, string $message = ''): void
{
    if ($expected !== $actual) {
        throw new RuntimeException(($message !== '' ? $message . ' : ' : '') . 'attendu ' . var_export($expected, true) . ', reçu ' . var_export($actual, true));
    }
}

function analyseTestTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function analyseTestThrows(callable $callback, string $class = InvalidArgumentException::class): void
{
    try {
        $callback();
    } catch (Throwable $error) {
        if ($error instanceof $class) {
            return;
        }
        throw new RuntimeException('Exception inattendue ' . $error::class . ' : ' . $error->getMessage());
    }
    throw new RuntimeException('Exception attendue ' . $class);
}

analyseTestCase('HTML autorisé et contenu dangereux supprimé', static function (): void {
    $html = analyseSanitizeHtml('<h2 onclick="alert(1)">Analyse</h2><p>Café <strong>important</strong></p><script>alert(1)</script><img src=x onerror=alert(1)><table><tr><th scope="col">Cause</th><td colspan="2">5</td></tr></table><a href="javascript:alert(1)" onclick="alert(1)">lien</a>');
    analyseTestTrue(str_contains($html, '<h2>Analyse</h2>'), 'Titre non conservé');
    analyseTestTrue(str_contains($html, 'Café <strong>important</strong>'), 'Texte accentué non conservé');
    analyseTestTrue(str_contains($html, '<table>'), 'Tableau non conservé');
    analyseTestTrue(str_contains($html, 'colspan="2"'), 'Colspan non conservé');
    analyseTestTrue(!str_contains($html, '<script'), 'Script conservé');
    analyseTestTrue(!str_contains($html, 'onclick'), 'Attribut événement conservé');
    analyseTestTrue(!str_contains($html, '<img'), 'Image conservée');
    analyseTestTrue(!str_contains($html, 'javascript:'), 'URL dangereuse conservée');
    analyseTestSame("Analyse\nCafé important\nCause | 5 |\nlien", analyseHtmlToText($html));
});

analyseTestCase('Balises inconnues déballées et HTML vide refusé', static function (): void {
    $html = analyseSanitizeHtml('<section><p>Texte</p></section>');
    analyseTestSame('<p>Texte</p>', $html);
    analyseTestThrows(static fn() => analyseSanitizeHtml('<script>alert(1)</script>'));
});

analyseTestCase('Markup converti en HTML avec sauts de ligne et tableau', static function (): void {
    $html = analyseSanitizeHtml("**Demande :** Donne les causes\n\n## Résultats\nPremière ligne\nDeuxième **importante**\n\n| Cause | Total |\n|---|---:|\n| **A** | 2 |\n| B | 1 |");
    analyseTestTrue(!str_contains($html, 'Demande'), 'Demande Markup conservée');
    analyseTestTrue(!str_contains($html, '##'), 'Titre Markup conservé');
    analyseTestTrue(str_contains($html, '<h2>Résultats</h2>'), 'Titre HTML absent');
    analyseTestTrue(str_contains($html, '<p>Première ligne<br>Deuxième <strong>importante</strong></p>'), 'Saut de ligne ou gras absent');
    analyseTestTrue(str_contains($html, '<table><thead><tr><th>Cause</th><th>Total</th></tr></thead><tbody>'), 'Tableau HTML absent');
    analyseTestTrue(str_contains($html, '<tr><td><strong>A</strong></td><td>2</td></tr><tr><td>B</td><td>1</td></tr>'), 'Lignes du tableau absentes');
    analyseTestSame($html, analyseSanitizeHtml($html), 'Conversion HTML non idempotente');
});

analyseTestCase('Demande supprimée et listes Markup converties', static function (): void {
    $html = analyseSanitizeHtml("### Demande initiale\nNe pas afficher\n\n### Analyse\n1. Premier\n2. Second\n\n> Attention\n> à la limite");
    analyseTestTrue(!str_contains($html, 'Demande'), 'Titre de demande conservé');
    analyseTestTrue(!str_contains($html, 'Ne pas afficher'), 'Contenu de la demande conservé');
    analyseTestTrue(str_contains($html, '<h3>Analyse</h3>'), 'Titre d’analyse absent');
    analyseTestTrue(str_contains($html, '<ol><li>Premier</li><li>Second</li></ol>'), 'Liste ordonnée absente');
    analyseTestTrue(str_contains($html, '<blockquote><p>Attention<br>à la limite</p></blockquote>'), 'Citation absente');

    $html = analyseSanitizeHtml('<h2>Question</h2><p>Ne pas afficher non plus</p><p>Résultat conservé</p>');
    analyseTestSame('<p>Résultat conservé</p>', $html);
});

analyseTestCase('Validation des champs analyse', static function (): void {
    $valid = analyseValidateInput(['nom' => 'Analyse', 'question' => 'Question', 'donnees' => "a;b\n1;2"]);
    analyseTestSame('Analyse', $valid['nom']);
    analyseTestThrows(static fn() => analyseValidateInput(['nom' => '', 'question' => 'Question', 'donnees' => 'a']));
    analyseTestThrows(static fn() => analyseValidateInput(['nom' => 'Analyse', 'question' => '', 'donnees' => 'a']));
    analyseTestThrows(static fn() => analyseValidateInput(['nom' => 'Analyse', 'question' => 'Question', 'donnees' => '']));
});

analyseTestCase('Double appel Mistral orienté analyse HTML', static function (): void {
    $prompts = [];
    $mock = static function (string $prompt) use (&$prompts): string {
        $prompts[] = $prompt;
        if (count($prompts) === 1) {
            return 'SELECT cause, COUNT(*) AS total FROM donnees GROUP BY cause ORDER BY total DESC LIMIT 5';
        }
        return '<h2>Classement</h2><ul><li>A : 2</li></ul><script>alert(1)</script>';
    };
    $result = analyseGenerateAnalysis("cause;valeur\nA;1\nB;2\nA;3\n", 'Donne les 5 premières causes', $mock);
    analyseTestSame(2, count($prompts));
    analyseTestTrue(str_contains($prompts[0], 'pas un graphique'), 'Prompt SQL ne précise pas le mode analyse');
    analyseTestTrue(str_contains($prompts[0], 'Donne les 5 premières causes'), 'Question absente du prompt SQL');
    analyseTestTrue(str_contains($prompts[1], 'fragment HTML'), 'Prompt final ne demande pas de HTML');
    analyseTestTrue(str_contains($prompts[1], 'Ne produis surtout pas un graphique'), 'Prompt final autorise un graphique');
    analyseTestTrue(str_contains($prompts[1], 'Ne répète ni la demande initiale'), 'Prompt final demande de répéter la demande');
    analyseTestTrue(str_contains($result['resultats'], '"total":"2"') || str_contains($result['resultats'], '"total":2'), 'Résultats SQL absents');
    analyseTestTrue(!str_contains($result['contenu_html'], '<script'), 'HTML final non assaini');
});

analyseTestCase('JSON converti en données tabulaires', static function (): void {
    $tsv = analyseNormalizeData('[{"cause":"Café","valeur":2},{"cause":"Thème","valeur":3}]');
    analyseTestTrue(str_contains($tsv, "cause\tvaleur"), 'Colonnes JSON absentes');
    analyseTestTrue(str_contains($tsv, "Café\t2"), 'Ligne JSON absente');
    [$db, $columns, $rowCount] = graphVersionImportDataToSqlite($tsv);
    analyseTestSame(2, $rowCount);
    analyseTestSame(['cause', 'valeur'], $columns);
});

analyseTestCase('SQL généré limité à une lecture', static function (): void {
    $mock = static fn(string $prompt): string => 'SELECT 1; DELETE FROM donnees';
    analyseTestThrows(static fn() => analyseGenerateAnalysis("a\n1\n", 'Question', $mock));
});

analyseTestCase('Jeton CSRF comparé', static function (): void {
    $_SESSION['analyse_csrf'] = str_repeat('a', 64);
    $_POST['csrf_token'] = str_repeat('a', 64);
    analyseTestTrue(analyseCsrfIsValid(), 'Jeton valide refusé');
    $_POST['csrf_token'] = str_repeat('b', 64);
    analyseTestTrue(!analyseCsrfIsValid(), 'Jeton invalide accepté');
    unset($_POST['csrf_token'], $_SESSION['analyse_csrf']);
});

$failures = 0;
foreach ($tests as [$name, $test]) {
    try {
        $test();
        echo '[OK] ' . $name . PHP_EOL;
    } catch (Throwable $error) {
        $failures++;
        fwrite(STDERR, '[ÉCHEC] ' . $name . ' : ' . $error->getMessage() . PHP_EOL);
    }
}

echo count($tests) - $failures . '/' . count($tests) . ' tests réussis.' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
