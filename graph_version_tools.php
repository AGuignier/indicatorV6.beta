<?php
function graphVersionColumnName(string $header, int $index, array &$used): string {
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
        'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
        'Ç' => 'C',
    ]);
    $name = preg_replace('/[^A-Za-z0-9_]+/', '_', $name);
    $name = trim((string)$name, '_');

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

function graphVersionQuoteIdentifier(string $identifier): string {
    return '"' . str_replace('"', '""', $identifier) . '"';
}

function graphVersionDelimiter(string $firstLine): string {
    $delimiter = "\t";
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

function graphVersionDataColumns(string $raw): array {
    $firstLine = strtok($raw, "\r\n");
    if ($firstLine === false) {
        $firstLine = $raw;
    }

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $raw);
    rewind($stream);
    $headers = fgetcsv($stream, 0, graphVersionDelimiter($firstLine), '"', '\\');
    fclose($stream);

    if (!is_array($headers) || count($headers) === 0) {
        throw new InvalidArgumentException('Impossible de lire les en-têtes des données.');
    }

    $used = [];
    $columns = [];
    foreach ($headers as $index => $header) {
        $columns[] = graphVersionColumnName((string)$header, $index, $used);
    }

    return $columns;
}

function graphVersionImportDataToSqlite(string $raw): array {
    $firstLine = strtok($raw, "\r\n");
    if ($firstLine === false) {
        $firstLine = $raw;
    }

    $delimiter = graphVersionDelimiter($firstLine);
    $columns = graphVersionDataColumns($raw);
    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $raw);
    rewind($stream);

    $headers = fgetcsv($stream, 0, $delimiter, '"', '\\');
    if (!is_array($headers) || count($headers) === 0) {
        fclose($stream);
        throw new InvalidArgumentException('Impossible de lire les en-têtes des données.');
    }

    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $columnDefs = array_map(
        static fn(string $column): string => graphVersionQuoteIdentifier($column) . ' TEXT',
        $columns
    );
    $db->exec('CREATE TABLE donnees (' . implode(', ', $columnDefs) . ')');

    $columnList = implode(', ', array_map('graphVersionQuoteIdentifier', $columns));
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $insert = $db->prepare('INSERT INTO donnees (' . $columnList . ') VALUES (' . $placeholders . ')');

    $db->beginTransaction();
    $rowCount = 0;
    while (($row = fgetcsv($stream, 0, $delimiter, '"', '\\')) !== false) {
        if (count($row) === 1 && trim((string)$row[0]) === '') {
            continue;
        }
        $row = array_pad($row, count($columns), '');
        if (count($row) > count($columns)) {
            $row = array_slice($row, 0, count($columns));
        }
        $insert->execute($row);
        $rowCount++;
        if ($rowCount >= 100000) {
            break;
        }
    }
    $db->commit();
    fclose($stream);

    if ($rowCount === 0) {
        throw new InvalidArgumentException('Aucune ligne de données importée.');
    }

    $db->exec('PRAGMA query_only = ON');

    return [$db, $columns, $rowCount];
}

function graphVersionSqlUsesColumn(string $sql, string $column): bool {
    $quoted = preg_quote($column, '/');
    return preg_match('/"' . $quoted . '"|`' . $quoted . '`|\b' . $quoted . '\b/i', $sql) === 1;
}

function graphVersionCompareDatasets(string $oldRaw, string $newRaw, string $sql): array {
    $oldColumns = graphVersionDataColumns($oldRaw);
    $newColumns = graphVersionDataColumns($newRaw);
    $missingColumns = array_values(array_diff($oldColumns, $newColumns));
    $addedColumns = array_values(array_diff($newColumns, $oldColumns));
    $selectAll = preg_match('/\bSELECT\s+(?:DISTINCT\s+)?(?:[A-Za-z_][A-Za-z0-9_]*\.)?\*/i', $sql) === 1;
    $missingQueryColumns = [];

    foreach ($missingColumns as $column) {
        if ($selectAll || graphVersionSqlUsesColumn($sql, $column)) {
            $missingQueryColumns[] = $column;
        }
    }

    if ($missingQueryColumns) {
        $message = 'Colonnes requises par la requête absentes du nouveau jeu de données : '
            . implode(', ', $missingQueryColumns) . '.';
        if ($addedColumns) {
            $message .= ' Colonnes ajoutées : ' . implode(', ', $addedColumns) . '.';
        }
        throw new InvalidArgumentException($message);
    }

    return [
        'oldColumns' => $oldColumns,
        'newColumns' => $newColumns,
        'missingColumns' => $missingColumns,
        'addedColumns' => $addedColumns,
    ];
}

function graphVersionValidateSelectSql(string $sql): string {
    $sql = trim($sql);
    $sql = preg_replace('/^```(?:sql)?\s*/i', '', $sql);
    $sql = preg_replace('/\s*```$/', '', $sql);
    $sql = trim((string)$sql);
    $sql = preg_replace('/;+\s*$/', '', (string)$sql);

    if ($sql === '') {
        throw new InvalidArgumentException('La requête SQL du graphe origine est vide.');
    }
    if (strpos($sql, ';') !== false) {
        throw new InvalidArgumentException('La requête du graphe origine contient plusieurs instructions.');
    }
    if (!preg_match('/^(SELECT|WITH)\b/i', $sql)) {
        throw new InvalidArgumentException('Seule une requête SELECT SQLite est autorisée.');
    }
    if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|ATTACH|DETACH|PRAGMA|VACUUM|REINDEX|REPLACE|TRUNCATE|GRANT|LOAD_EXTENSION)\b/i', $sql)) {
        throw new InvalidArgumentException('La requête du graphe origine contient une instruction interdite.');
    }
    if (strpos($sql, '--') !== false || strpos($sql, '/*') !== false) {
        throw new InvalidArgumentException('Les commentaires SQL ne sont pas acceptés.');
    }
    if (stripos($sql, 'limit') === false) {
        $sql .= ' LIMIT 500';
    }

    return $sql;
}

function graphVersionMatchingBracket(string $text, int $start): int {
    $depth = 0;
    $quote = null;
    $escaped = false;
    $lineComment = false;
    $blockComment = false;
    $length = strlen($text);

    for ($i = $start; $i < $length; $i++) {
        $char = $text[$i];
        $next = $i + 1 < $length ? $text[$i + 1] : '';

        if ($lineComment) {
            if ($char === "\n") {
                $lineComment = false;
            }
            continue;
        }
        if ($blockComment) {
            if ($char === '*' && $next === '/') {
                $blockComment = false;
                $i++;
            }
            continue;
        }
        if ($quote !== null) {
            if ($escaped) {
                $escaped = false;
                continue;
            }
            if ($char === '\\') {
                $escaped = true;
                continue;
            }
            if ($char === $quote) {
                $quote = null;
            }
            continue;
        }
        if ($char === '/' && $next === '/') {
            $lineComment = true;
            $i++;
            continue;
        }
        if ($char === '/' && $next === '*') {
            $blockComment = true;
            $i++;
            continue;
        }
        if ($char === "'" || $char === '"' || $char === '`') {
            $quote = $char;
            continue;
        }
        if ($char === '[') {
            $depth++;
        }
        if ($char === ']') {
            $depth--;
            if ($depth === 0) {
                return $i;
            }
        }
    }

    throw new InvalidArgumentException('Le bloc de données JavaScript est incomplet.');
}

function graphVersionJsonEncode($value): string {
    $json = json_encode(
        $value,
        JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT | JSON_INVALID_UTF8_SUBSTITUTE
        | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT
    );
    if ($json === false) {
        throw new InvalidArgumentException('Impossible d’encoder les nouvelles valeurs en JSON.');
    }

    return $json;
}

function graphVersionApplyMetadata(string $html, int $version, string $dateCreation): string {
    $timestamp = strtotime($dateCreation);
    $date = $timestamp !== false ? date('d/m/Y', $timestamp) : $dateCreation;
    $label = 'Version ' . $version . ' · création : ' . $date;
    $block = '<div id="graph-version-meta" style="position:fixed;top:8px;right:8px;z-index:9999;'
        . 'padding:4px 8px;border-radius:999px;background:#eef1ff;color:#4361ee;'
        . 'font:600 12px Arial,sans-serif;pointer-events:none;">'
        . htmlspecialchars($label, ENT_QUOTES, 'UTF-8') . '</div>';

    if (preg_match('/<div\b[^>]*\bid=["\']graph-version-meta["\'][^>]*>.*?<\/div>/is', $html, $matches, PREG_OFFSET_CAPTURE)) {
        $position = $matches[0][1];
        return substr($html, 0, $position) . $block . substr($html, $position + strlen($matches[0][0]));
    }

    if (preg_match('/<body\b[^>]*>/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
        $position = $matches[0][1] + strlen($matches[0][0]);
        return substr($html, 0, $position) . $block . substr($html, $position);
    }

    return $block . $html;
}

function graphVersionReplaceArrayProperty(string $text, string $property, string $json, int $offset = 0): array {
    $pattern = '/\b' . preg_quote($property, '/') . '\s*:\s*\[/i';
    if (!preg_match($pattern, $text, $matches, PREG_OFFSET_CAPTURE, $offset)) {
        throw new InvalidArgumentException('Propriété ' . $property . '[...] introuvable.');
    }

    $fullMatch = $matches[0][0];
    $position = $matches[0][1];
    $open = $position + strlen($fullMatch) - 1;
    $close = graphVersionMatchingBracket($text, $open);
    $updated = substr($text, 0, $open) . $json . substr($text, $close + 1);

    return [$updated, $open + strlen($json)];
}

function graphVersionChartValues(array $rows): array {
    $columns = array_keys($rows[0]);
    if (count($columns) < 2) {
        throw new InvalidArgumentException('Au moins deux colonnes sont nécessaires pour alimenter labels et datasets.');
    }

    $labelColumn = array_shift($columns);
    $labels = array_column($rows, $labelColumn);
    $datasets = [];
    foreach ($columns as $column) {
        $datasets[] = array_column($rows, $column);
    }

    return [$labels, $datasets];
}

function graphVersionReplaceChartProperties(string $html, array $rows): string {
    [$labels, $datasetValues] = graphVersionChartValues($rows);
    [$html, $offset] = graphVersionReplaceArrayProperty($html, 'labels', graphVersionJsonEncode($labels));

    if (!preg_match('/\bdatasets\s*:\s*\[/i', $html, $matches, PREG_OFFSET_CAPTURE)) {
        throw new InvalidArgumentException('Propriété datasets[...] introuvable.');
    }
    $fullMatch = $matches[0][0];
    $position = $matches[0][1];
    $open = $position + strlen($fullMatch) - 1;
    $close = graphVersionMatchingBracket($html, $open);
    $datasetsBlock = substr($html, $open, $close - $open + 1);

    $dataOffset = 0;
    $index = 0;
    while (preg_match('/\bdata\s*:\s*\[/i', $datasetsBlock, $matches, PREG_OFFSET_CAPTURE, $dataOffset)) {
        if (!array_key_exists($index, $datasetValues)) {
            throw new InvalidArgumentException('Le HTML contient plus de séries que les colonnes de résultat.');
        }
        [$datasetsBlock, $dataOffset] = graphVersionReplaceArrayProperty(
            $datasetsBlock,
            'data',
            graphVersionJsonEncode($datasetValues[$index]),
            $dataOffset
        );
        $index++;
    }

    if ($index !== count($datasetValues)) {
        throw new InvalidArgumentException('Le nombre de séries du HTML ne correspond pas aux colonnes de résultat.');
    }

    return substr($html, 0, $open) . $datasetsBlock . substr($html, $close + 1);
}

function graphVersionReplaceData(string $html, array $rows): string {
    $pattern = '/\b(?:const|let|var)\s+([A-Za-z_$][A-Za-z0-9_$]*)\s*=\s*\[/i';
    $offset = 0;
    while (preg_match($pattern, $html, $matches, PREG_OFFSET_CAPTURE, $offset)) {
        $fullMatch = $matches[0][0];
        $position = $matches[0][1];
        $name = $matches[1][0];

        if (preg_match('/^(?:data|donnees|values|rows|chartData|graphData)(?:[0-9_]|[A-Z]|$)/', $name)) {
            $open = $position + strlen($fullMatch) - 1;
            $close = graphVersionMatchingBracket($html, $open);
            return substr($html, 0, $open) . graphVersionJsonEncode($rows) . substr($html, $close + 1);
        }

        $offset = $position + strlen($fullMatch);
    }

    try {
        return graphVersionReplaceChartProperties($html, $rows);
    } catch (InvalidArgumentException $e) {
        throw new InvalidArgumentException(
            'Format HTML non reconnu. Formats acceptés : bloc data = [...] ou propriétés Chart.js labels: [...] et datasets: [{ data: [...] }]. '
            . $e->getMessage()
        );
    }
}
