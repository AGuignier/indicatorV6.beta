<?php
declare(strict_types=1);

$autoload = __DIR__ . '/../vendor/autoload.php';
if (!is_file($autoload)) {
    fwrite(STDERR, 'Test Excel refusé : exécutez composer install pour installer PhpSpreadsheet.' . PHP_EOL);
    exit(2);
}
require_once $autoload;
require_once __DIR__ . '/../flux_data.php';
require_once __DIR__ . '/../graph_version_tools.php';

use PhpOffice\PhpSpreadsheet\IOFactory;
use PhpOffice\PhpSpreadsheet\Spreadsheet;

function excelTestSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' : ' . var_export($actual, true));
    }
}

function excelTestTrue(bool $condition, string $message): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

$book = new Spreadsheet();
$sheet = $book->getActiveSheet();
$sheet->fromArray([
    ['Nom', 'Valeur', 'Valeur'],
    ['Café', 12, 13],
    ['Thème', 20, 21],
    ['', '', ''],
    ['Zero', null, null],
]);
$sheet->setCellValue('B5', 0);
$sheet->setCellValue('C5', false);
$paths = [];

try {
    foreach (['xlsx', 'xls'] as $extension) {
        $base = tempnam(sys_get_temp_dir(), 'indicator_excel_test_');
        $path = $base . '.' . $extension;
        rename($base, $path);
        $paths[] = $path;
        IOFactory::createWriter($book, $extension === 'xlsx' ? 'Xlsx' : 'Xls')->save($path);
        $parsed = fluxParseContent(file_get_contents($path), 'classeur.' . $extension);
        excelTestSame($extension, $parsed['format'], 'Format conserve');
        excelTestSame(['Nom', 'Valeur', 'Valeur_2'], $parsed['colonnes'], 'Colonnes normalisées');
        excelTestSame(3, count($parsed['lignes']), 'Lignes vides ignorées');
        excelTestSame('Café', $parsed['lignes'][0]['Nom'], 'Accents conservés');
        excelTestSame('0', (string) $parsed['lignes'][2]['Valeur'], 'Zéro conserve');
        excelTestTrue(preg_match('//u', $parsed['contenu']) === 1, 'Contenu normalise non UTF-8');
        excelTestTrue(str_starts_with($parsed['contenu'], "Nom\tValeur\tValeur_2"), 'Contenu TSV absent');
        [$db, $columns, $rowCount] = graphVersionImportDataToSqlite($parsed['contenu']);
        excelTestSame(3, $rowCount, 'Import SQLite incompatible');
        excelTestSame(['Nom', 'Valeur', 'Valeur_2'], $columns, 'Colonnes SQLite incompatibles');
        echo '[OK] Import ' . strtoupper($extension) . ' et conversion TSV/SQLite' . PHP_EOL;
    }

    $invalid = false;
    try {
        fluxParseContent("col1,col2\n1,2", 'invalide.xlsx');
    } catch (InvalidArgumentException $error) {
        $invalid = true;
    }
    excelTestTrue($invalid, 'Classeur invalide accepte');
    echo '[OK] Classeur invalide refuse' . PHP_EOL;
} finally {
    $book->disconnectWorksheets();
    foreach ($paths as $path) {
        if (is_file($path)) {
            unlink($path);
        }
    }
}
