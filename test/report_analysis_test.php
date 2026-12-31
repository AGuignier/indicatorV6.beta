<?php
declare(strict_types=1);

require_once __DIR__ . '/../report_files.php';

function reportAnalysisTestTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$html = '<!DOCTYPE html><html><body>'
    . '<div class="report-analysis-marker" data-report-analysis-marker="debut" data-analyse-id="42"><span data-editor-only="true">Début analyse #42</span></div>'
    . '<h2>Analyse</h2><table><tbody><tr><td>Valeur</td></tr></tbody></table>'
    . '<div class="report-analysis-marker" data-report-analysis-marker="fin" data-analyse-id="42"><span data-editor-only="true">Fin analyse #42</span></div>'
    . '<script>alert(1)</script></body></html>';

$clean = sanitizeReportHtml($html);
reportAnalysisTestTrue(substr_count($clean, 'data-report-analysis-marker=') === 2, 'Les deux marqueurs ne sont pas conservés.');
reportAnalysisTestTrue(substr_count($clean, 'data-analyse-id="42"') === 2, 'Les identifiants des marqueurs ne sont pas conservés.');
reportAnalysisTestTrue(str_contains($clean, 'data-report-analysis-marker="debut"'), 'Le marqueur de début est absent.');
reportAnalysisTestTrue(str_contains($clean, 'data-report-analysis-marker="fin"'), 'Le marqueur de fin est absent.');
reportAnalysisTestTrue(str_contains($clean, '<h2>Analyse</h2>'), 'Le HTML de l’analyse est absent.');
reportAnalysisTestTrue(str_contains($clean, '<table>'), 'Le tableau HTML est absent.');
reportAnalysisTestTrue(!str_contains($clean, '<script'), 'Le script dangereux est conservé.');

$document = new DOMDocument();
$document->loadHTML($clean, LIBXML_NONET | LIBXML_NOERROR | LIBXML_NOWARNING);
$editorOnly = [];
foreach ((new DOMXPath($document))->query('//*[@data-editor-only]') ?: [] as $element) {
    $editorOnly[] = $element;
}
foreach ($editorOnly as $element) {
    $element->parentNode?->removeChild($element);
}
$body = $document->getElementsByTagName('body')->item(0);
$content = '';
foreach ($body?->childNodes ?? [] as $child) {
    $content .= $document->saveHTML($child);
}

reportAnalysisTestTrue(!str_contains($content, 'Début analyse #42'), 'Le libellé éditeur de début est conservé.');
reportAnalysisTestTrue(!str_contains($content, 'Fin analyse #42'), 'Le libellé éditeur de fin est conservé.');
reportAnalysisTestTrue(substr_count($content, 'data-report-analysis-marker=') === 2, 'Les marqueurs sont supprimés avec les libellés éditeur.');
reportAnalysisTestTrue(substr_count($content, 'data-analyse-id="42"') === 2, 'Les identifiants sont supprimés avec les libellés éditeur.');

echo "Marqueurs d’analyse du rapport conservés.\n";
