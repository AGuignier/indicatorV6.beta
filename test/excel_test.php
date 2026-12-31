<?php
declare(strict_types=1);

require_once __DIR__ . '/../autoload.php';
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

$sourceRoot = realpath(__DIR__ . '/../src') . DIRECTORY_SEPARATOR;
foreach ([
    PhpOffice\PhpSpreadsheet\IOFactory::class,
    Composer\Pcre\Preg::class,
    Psr\SimpleCache\CacheInterface::class,
    Matrix\Matrix::class,
    Complex\Complex::class,
    ZipStream\ZipStream::class,
] as $class) {
    $reflection = new ReflectionClass($class);
    excelTestTrue(str_starts_with($reflection->getFileName(), $sourceRoot), 'Composant non local : ' . $class);
}
echo '[OK] Composants PhpSpreadsheet chargés depuis src/' . PHP_EOL;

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
$sheet->setCellValue('C2', '=B2*2');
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
        excelTestSame('24', (string) $parsed['lignes'][0]['Valeur_2'], 'Formule non calculée');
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
