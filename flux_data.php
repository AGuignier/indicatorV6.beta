<?php
declare(strict_types=1);

const FLUX_MAX_FILE_SIZE = 5242880;
const FLUX_MAX_ROWS = 10000;

function fluxIsList(array $value): bool
{
    if (function_exists('array_is_list')) {
        return array_is_list($value);
    }
    if ($value === []) {
        return true;
    }

    return array_keys($value) === range(0, count($value) - 1);
}

function fluxColumnName(string $header, int $index, array &$used): string
{
    $name = trim($header);
    $name = strtr($name, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
        'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'Á' => 'A',
        'È' => 'E', 'É' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O',
        'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U', 'Ç' => 'C',
    ]);
    $name = trim((string) preg_replace('/[^A-Za-z0-9_]+/', '_', $name), '_');
    if ($name === '') {
        $name = 'col_' . ($index + 1);
    }
    if (preg_match('/^[0-9]/', $name)) {
        $name = 'col_' . $name;
    }

    $base = $name;
    $suffix = 2;
    while (isset($used[strtolower($name)])) {
        $name = $base . '_' . $suffix;
        $suffix++;
    }
    $used[strtolower($name)] = true;

    return $name;
}

function fluxNormalizeColumns(array $headers): array
{
    $used = [];
    $columns = [];
    foreach (array_values($headers) as $index => $header) {
        $columns[] = fluxColumnName((string) $header, $index, $used);
    }
    if ($columns === []) {
        throw new InvalidArgumentException('Le jeu de données ne contient aucune colonne.');
    }

    return $columns;
}

function fluxScalarValue($value)
{
    if ($value === null || is_string($value) || is_int($value) || is_float($value) || is_bool($value)) {
        return $value;
    }
    if (is_array($value) || is_object($value)) {
        return json_encode($value, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    }

    return (string) $value;
}

function fluxNormalizeTable(array $columns, array $rows): array
{
    $originalColumns = array_values($columns);
    $columns = fluxNormalizeColumns($originalColumns);
    $normalizedRows = [];
    foreach ($rows as $row) {
        if (!is_array($row)) {
            throw new InvalidArgumentException('Chaque ligne du jeu de données doit être un tableau ou un objet.');
        }
        if (fluxIsList($row)) {
            $values = $row;
        } else {
            $values = [];
            foreach ($originalColumns as $originalColumn) {
                $values[] = $row[$originalColumn] ?? null;
            }
        }
        $values = array_pad($values, count($columns), null);
        $values = array_slice($values, 0, count($columns));
        $normalized = [];
        foreach ($columns as $index => $column) {
            $normalized[$column] = fluxScalarValue($values[$index]);
        }
        $normalizedRows[] = $normalized;
        if (count($normalizedRows) > FLUX_MAX_ROWS) {
            throw new InvalidArgumentException('Le jeu de données ne peut pas dépasser ' . FLUX_MAX_ROWS . ' lignes.');
        }
    }

    if ($normalizedRows === []) {
        throw new InvalidArgumentException('Le jeu de données ne contient aucune ligne.');
    }

    return ['colonnes' => $columns, 'lignes' => $normalizedRows];
}

function fluxNormalizeObjects(array $rows): array
{
    if ($rows === []) {
        throw new InvalidArgumentException('Le jeu de données ne contient aucune ligne.');
    }

    $headers = [];
    foreach ($rows as $row) {
        if (!is_array($row) || fluxIsList($row)) {
            throw new InvalidArgumentException('Le JSON doit contenir une liste d’objets ou un tableau colonnes/lignes.');
        }
        foreach (array_keys($row) as $key) {
            if (!in_array((string) $key, $headers, true)) {
                $headers[] = (string) $key;
            }
        }
    }

    $normalizedColumns = fluxNormalizeColumns($headers);
    $columnMap = array_combine($headers, $normalizedColumns);
    $normalizedRows = [];
    foreach ($rows as $row) {
        $normalized = array_fill_keys($normalizedColumns, null);
        foreach ($row as $key => $value) {
            $normalized[$columnMap[(string) $key]] = fluxScalarValue($value);
        }
        $normalizedRows[] = $normalized;
        if (count($normalizedRows) > FLUX_MAX_ROWS) {
            throw new InvalidArgumentException('Le jeu de données ne peut pas dépasser ' . FLUX_MAX_ROWS . ' lignes.');
        }
    }

    return ['colonnes' => $normalizedColumns, 'lignes' => $normalizedRows];
}

function fluxDelimiter(string $firstLine, string $extension): string
{
    if ($extension === 'tsv' || $extension === 'tab') {
        return "\t";
    }

    $delimiter = ',';
    $bestCount = 0;
    foreach (["\t", ';', ','] as $candidate) {
        $count = count(str_getcsv($firstLine, $candidate, '"', '\\'));
        if ($count > $bestCount) {
            $bestCount = $count;
            $delimiter = $candidate;
        }
    }

    return $delimiter;
}

function fluxParseDelimited(string $content, string $extension): array
{
    $firstLine = strtok($content, "\r\n");
    if ($firstLine === false) {
        $firstLine = $content;
    }
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $content);
    rewind($stream);
    $delimiter = fluxDelimiter($firstLine, $extension);
    $headers = fgetcsv($stream, 0, $delimiter, '"', '\\');
    if (!is_array($headers)) {
        fclose($stream);
        throw new InvalidArgumentException('Impossible de lire les en-têtes du fichier.');
    }
    $columns = fluxNormalizeColumns($headers);
    $rows = [];
    while (($values = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
        if (count($values) === 1 && trim((string) $values[0]) === '') {
            continue;
        }
        $values = array_pad($values, count($columns), '');
        $values = array_slice($values, 0, count($columns));
        $row = [];
        foreach ($columns as $index => $column) {
            $row[$column] = $values[$index];
        }
        $rows[] = $row;
        if (count($rows) > FLUX_MAX_ROWS) {
            fclose($stream);
            throw new InvalidArgumentException('Le fichier ne peut pas dépasser ' . FLUX_MAX_ROWS . ' lignes.');
        }
    }
    fclose($stream);

    if ($rows === []) {
        throw new InvalidArgumentException('Le fichier ne contient aucune ligne de données.');
    }

    return ['colonnes' => $columns, 'lignes' => $rows];
}

function fluxParseExcel(string $content, string $extension): array
{
    $temporary = tempnam(sys_get_temp_dir(), 'indicator_excel_');
    if ($temporary === false) {
        throw new RuntimeException('Impossible de créer le fichier temporaire Excel.');
    }
    $spreadsheet = null;

    try {
        if (file_put_contents($temporary, $content) === false) {
            throw new RuntimeException('Impossible d’écrire le fichier temporaire Excel.');
        }
        $composerAutoload = __DIR__ . '/vendor/autoload.php';
        ob_start();
        try {
            if (is_file($composerAutoload)) {
                require_once $composerAutoload;
            } elseif (is_file(__DIR__ . '/autoload.php')) {
                require_once __DIR__ . '/autoload.php';
            } else {
                throw new RuntimeException('Les dépendances Excel sont absentes.');
            }
        } finally {
            ob_end_clean();
        }

        $reader = \PhpOffice\PhpSpreadsheet\IOFactory::createReader($extension === 'xls' ? 'Xls' : 'Xlsx');
        $reader->setReadDataOnly(true);
        $spreadsheet = $reader->load($temporary);
        $rows = $spreadsheet->getActiveSheet()->toArray(null, true, true, false);
    } catch (Throwable $error) {
        if ($error instanceof \PhpOffice\PhpSpreadsheet\Reader\Exception || $error instanceof \PhpOffice\PhpSpreadsheet\Exception) {
            throw new InvalidArgumentException('Le classeur Excel est invalide ou illisible.', 0, $error);
        }
        throw new RuntimeException('Impossible de lire le classeur Excel. Vérifiez le fichier et les dépendances Composer.', 0, $error);
    } finally {
        if ($spreadsheet !== null) {
            $spreadsheet->disconnectWorksheets();
        }
        if (is_file($temporary)) {
            unlink($temporary);
        }
    }

    $rows = array_values(array_filter($rows, static function (array $row): bool {
        foreach ($row as $value) {
            if ($value !== null && (!is_string($value) || trim($value) !== '')) {
                return true;
            }
        }

        return false;
    }));
    if ($rows === []) {
        throw new InvalidArgumentException('Le classeur Excel est vide.');
    }
    $headers = array_shift($rows);

    return fluxNormalizeTable($headers, $rows);
}

function fluxParseContent(string $content, string $filename): array
{
    if ($content === '') {
        throw new InvalidArgumentException('Le fichier est vide.');
    }
    if (strlen($content) > FLUX_MAX_FILE_SIZE) {
        throw new InvalidArgumentException('Le fichier ne peut pas dépasser 5 Mo.');
    }

    $extension = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $normalizedContent = $content;
    if (in_array($extension, ['xls', 'xlsx'], true)) {
        $parsed = fluxParseExcel($content, $extension);
        $normalizedContent = fluxRowsToTsv($parsed['colonnes'], $parsed['lignes']);
    } else {
        if (preg_match('//u', $content) !== 1) {
            throw new InvalidArgumentException('Le fichier doit être encodé en UTF-8.');
        }
        $content = preg_replace('/^\xEF\xBB\xBF/', '', $content);
        $normalizedContent = $content;
        if ($extension === 'json') {
            $decoded = json_decode($content, true);
            if (!is_array($decoded)) {
                throw new InvalidArgumentException('Le fichier JSON est invalide.');
            }
            if (isset($decoded['colonnes'], $decoded['lignes']) && is_array($decoded['colonnes']) && is_array($decoded['lignes'])) {
                $parsed = fluxNormalizeTable($decoded['colonnes'], $decoded['lignes']);
            } else {
                $rows = $decoded;
                foreach (['donnees', 'data', 'rows'] as $key) {
                    if (isset($decoded[$key]) && is_array($decoded[$key])) {
                        $rows = $decoded[$key];
                        break;
                    }
                }
                $parsed = fluxIsList($rows) ? fluxNormalizeObjects($rows) : fluxNormalizeObjects([$rows]);
            }
        } elseif (in_array($extension, ['csv', 'tsv', 'tab', 'txt', 'md'], true)) {
            $parsed = fluxParseDelimited($content, $extension);
        } else {
            throw new InvalidArgumentException('Formats acceptés : CSV, TSV, TXT, MD, JSON, XLS et XLSX.');
        }
    }

    $parsed['format'] = $extension;
    $parsed['contenu'] = $normalizedContent;

    return $parsed;
}

function fluxReadUploadedFile(array $file): array
{
    $error = (int) ($file['error'] ?? UPLOAD_ERR_NO_FILE);
    if ($error === UPLOAD_ERR_NO_FILE) {
        throw new InvalidArgumentException('Aucun fichier reçu.');
    }
    if ($error !== UPLOAD_ERR_OK) {
        throw new InvalidArgumentException('Le téléversement du fichier a échoué.');
    }
    if (!isset($file['tmp_name'], $file['name']) || !is_uploaded_file($file['tmp_name'])) {
        throw new InvalidArgumentException('Le fichier téléversé est invalide.');
    }
    if ((int) ($file['size'] ?? 0) > FLUX_MAX_FILE_SIZE) {
        throw new InvalidArgumentException('Le fichier ne peut pas dépasser 5 Mo.');
    }

    $content = file_get_contents($file['tmp_name'], false, null, 0, FLUX_MAX_FILE_SIZE + 1);
    if (!is_string($content)) {
        throw new InvalidArgumentException('Impossible de lire le fichier téléversé.');
    }
    $filename = basename((string) $file['name']);
    $parsed = fluxParseContent($content, $filename);

    return ['nom_fichier' => $filename, 'donnees' => $parsed];
}

function fluxJsonEncode($value): string
{
    $json = json_encode(
        $value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE
    );
    if (!is_string($json)) {
        throw new RuntimeException('Impossible d’encoder le jeu de données.');
    }

    return $json;
}

function fluxRowsToTsv(array $columns, array $rows): string
{
    $stream = fopen('php://temp', 'r+');
    if ($stream === false) {
        throw new RuntimeException('Impossible de créer le flux TSV.');
    }

    try {
        if (fputcsv($stream, array_values($columns), "\t", '"', '\\') === false) {
            throw new RuntimeException('Impossible d’écrire les colonnes TSV.');
        }
        foreach ($rows as $row) {
            if (!is_array($row)) {
                throw new InvalidArgumentException('Ligne de données invalide.');
            }
            $values = [];
            foreach ($columns as $column) {
                $value = $row[$column] ?? null;
                if ($value === null) {
                    $values[] = '';
                } elseif (is_bool($value)) {
                    $values[] = $value ? 'true' : 'false';
                } elseif (is_array($value) || is_object($value)) {
                    $values[] = fluxJsonEncode($value);
                } else {
                    $values[] = (string) $value;
                }
            }
            if (fputcsv($stream, $values, "\t", '"', '\\') === false) {
                throw new RuntimeException('Impossible d’écrire une ligne TSV.');
            }
        }
        rewind($stream);
        $content = stream_get_contents($stream);
        if (!is_string($content)) {
            throw new RuntimeException('Impossible de lire le flux TSV.');
        }

        return $content;
    } finally {
        fclose($stream);
    }
}
