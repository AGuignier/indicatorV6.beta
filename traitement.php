<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$currentUserId = (int)($_SESSION['user_id'] ?? 0);
if ($currentUserId <= 0) {
    header('Location: login.html');
    exit;
}

$progressStream = (isset($_POST['progress']) && $_POST['progress'] === '1');
if ($progressStream) {
    header('Content-Type: application/x-ndjson; charset=utf-8');
    header('Cache-Control: no-cache, no-transform');
    header('X-Accel-Buffering: no');
    while (ob_get_level() > 0) {
        ob_end_flush();
    }
}

require_once __DIR__ . '/init.php';
require_once __DIR__ . '/db_connect.php';
require_once __DIR__ . '/storage.php';
require_once __DIR__ . '/graph_version_tools.php';

function emitEvent(string $type, array $data = []): void {
    global $progressStream;
    if (!$progressStream) {
        return;
    }
    echo json_encode(array_merge(['type' => $type], $data), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n";
    flush();
}

function progressStep(string $step, string $status, string $message = ''): void {
    emitEvent('progress', ['step' => $step, 'status' => $status, 'message' => $message]);
}

function fail(string $message, int $status = 400): void {
    global $progressStream;
    if ($progressStream) {
        emitEvent('error', ['message' => $message, 'status' => $status]);
        exit;
    }
    http_response_code($status);
    header('Content-Type: text/plain; charset=utf-8');
    exit($message);
}

function mistralCall(string $prompt): string {
    global $apiUrl, $apiKey;

    $payload = [
        'model' => 'mistral-small-latest',
        'messages' => [
            ['role' => 'user', 'content' => $prompt],
        ],
        'temperature' => 0.1,
    ];

    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($jsonPayload === false) {
        fail('Erreur d’encodage JSON de la requête Mistral : ' . json_last_error_msg(), 400);
    }

    $ch = curl_init($apiUrl);
    curl_setopt_array($ch, [
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_POST => true,
        CURLOPT_POSTFIELDS => $jsonPayload,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_TIMEOUT => 120,
    ]);

    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        fail('Erreur lors de l’appel à Mistral : ' . $error, 502);
    }

    $status = (int)curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);

    $result = json_decode((string)$response, true);
    if ($status >= 400 || !is_array($result)) {
        $apiMessage = '';
        if (is_array($result)) {
            if (isset($result['message']) && is_string($result['message'])) {
                $apiMessage = $result['message'];
            } elseif (isset($result['error']) && is_array($result['error']) && isset($result['error']['message'])) {
                $apiMessage = (string)$result['error']['message'];
            } elseif (isset($result['error']) && is_string($result['error'])) {
                $apiMessage = $result['error'];
            }
        }
        fail('Réponse Mistral invalide (HTTP ' . $status . ') ' . substr($apiMessage, 0, 300), 502);
    }

    return (string)($result['choices'][0]['message']['content'] ?? '');
}

function columnName(string $header, int $index, array &$used): string {
    $name = trim($header);
    $name = strtr($name, [
        'à' => 'a', 'â' => 'a', 'ä' => 'a', 'á' => 'a',
        'è' => 'e', 'é' => 'e', 'ê' => 'e', 'ë' => 'e',
        'ì' => 'i', 'í' => 'i', 'î' => 'i', 'ï' => 'i',
        'ò' => 'o', 'ó' => 'o', 'ô' => 'o', 'ö' => 'o',
        'ù' => 'u', 'ú' => 'u', 'û' => 'u', 'ü' => 'u',
        'ç' => 'c', 'ñ' => 'n',
        'À' => 'A', 'Â' => 'A', 'Ä' => 'A', 'É' => 'E', 'È' => 'E', 'Ê' => 'E', 'Ë' => 'E',
        'Î' => 'I', 'Ï' => 'I', 'Ô' => 'O', 'Ö' => 'O', 'Ù' => 'U', 'Û' => 'U', 'Ü' => 'U',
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

function quoteIdentifier(string $identifier): string {
    return '"' . str_replace('"', '""', $identifier) . '"';
}

function importDataToSqlite(string $raw): array {
    $firstLine = strtok($raw, "\r\n");
    if ($firstLine === false) {
        $firstLine = $raw;
    }

    $delimiter = "\t";
    $bestCount = 0;
    foreach (["\t", ';', ','] as $candidate) {
        $count = count(str_getcsv($firstLine, $candidate));
        if ($count > $bestCount) {
            $bestCount = $count;
            $delimiter = $candidate;
        }
    }

    $stream = fopen('php://temp', 'r+');
    fwrite($stream, $raw);
    rewind($stream);

    $headers = fgetcsv($stream, 0, $delimiter);
    if (!is_array($headers) || count($headers) === 0) {
        fclose($stream);
        fail('Impossible de lire les en-têtes des données.');
    }

    $used = [];
    $columns = [];
    foreach ($headers as $index => $header) {
        $columns[] = columnName((string)$header, $index, $used);
    }

    $db = new PDO('sqlite::memory:');
    $db->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

    $columnDefs = array_map(
        static fn(string $column): string => quoteIdentifier($column) . ' TEXT',
        $columns
    );
    $db->exec('CREATE TABLE donnees (' . implode(', ', $columnDefs) . ')');

    $columnList = implode(', ', array_map('quoteIdentifier', $columns));
    $placeholders = implode(', ', array_fill(0, count($columns), '?'));
    $insert = $db->prepare('INSERT INTO donnees (' . $columnList . ') VALUES (' . $placeholders . ')');

    $db->beginTransaction();
    $rowCount = 0;
    while (($row = fgetcsv($stream, 0, $delimiter)) !== false) {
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
        fail('Aucune ligne de données importée.');
    }

    $db->exec('PRAGMA query_only = ON');

    return [$db, $columns, $rowCount];
}

function validateSelectSql(string $sql): string {
    $sql = trim($sql);
    $sql = preg_replace('/^```(?:sql)?\s*/i', '', $sql);
    $sql = preg_replace('/\s*```$/', '', $sql);
    $sql = trim((string)$sql);
    $sql = preg_replace('/;+\s*$/', '', (string)$sql);

    if ($sql === '') {
        fail('La réponse SQL est vide.', 502);
    }
    if (strpos($sql, ';') !== false) {
        fail('Requête refusée : plusieurs instructions SQL détectées.');
    }
    if (!preg_match('/^(SELECT|WITH)\b/i', $sql)) {
        fail('Requête refusée : seul un SELECT SQLite est autorisé.');
    }
    if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|ATTACH|DETACH|PRAGMA|VACUUM|REINDEX|REPLACE|TRUNCATE|GRANT|LOAD_EXTENSION)\b/i', $sql)) {
        fail('Requête refusée : instruction SQL interdite.');
    }
    if (strpos($sql, '--') !== false || strpos($sql, '/*') !== false) {
        fail('Requête refusée : les commentaires SQL sont interdits.');
    }
    if (stripos($sql, 'limit') === false) {
        $sql .= ' LIMIT 500';
    }

    return $sql;
}

function rowsToDelimited(array $rows, string $delimiter = "\t"): string {
    if (count($rows) === 0) {
        return '';
    }

    $stream = fopen('php://temp', 'r+');
    fputcsv($stream, array_keys($rows[0]), $delimiter);
    foreach ($rows as $row) {
        fputcsv($stream, array_values($row), $delimiter);
    }
    rewind($stream);
    $content = stream_get_contents($stream);
    fclose($stream);

    return (string)$content;
}

function extractHtml(string $text): string {
    $text = trim($text);
    if (preg_match('/```(?:html|javascript|js)?\s*(.*?)```/si', $text, $matches)) {
        return trim($matches[1]);
    }
    return $text;
}

if (($_SERVER['REQUEST_METHOD'] ?? '') !== 'POST') {
    header('Location: creer.html');
    exit;
}

$donnees = trim((string)($_POST['data'] ?? ''));
$question = trim((string)($_POST['question'] ?? ''));
if ($donnees === '' || $question === '') {
    fail('Les champs data et question sont obligatoires.');
}

progressStep('import', 'running');
[$db, $columns, $rowCount] = importDataToSqlite($donnees);
progressStep('import', 'done', $rowCount . ' lignes importées');

$sample = $db->query('SELECT * FROM donnees LIMIT 3')->fetchAll(PDO::FETCH_ASSOC);
$columnListForPrompt = implode(', ', array_map(
    static fn(string $column): string => $column . ' TEXT',
    $columns
));

$sqlPrompt = "Tu génères une seule requête SQL SQLite SELECT en lecture seule.\n"
    . "Table unique : donnees\n"
    . "Colonnes : " . $columnListForPrompt . "\n"
    . "Exemples de lignes (JSON) : " . json_encode($sample, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) . "\n"
    . "Demande utilisateur : " . $question . "\n"
    . "Réponds uniquement avec le SELECT SQL, sans markdown, sans commentaire, sans point-virgule final. "
    . "Utilise uniquement la table donnees et ses colonnes. Pour un comptage, utilise COUNT(*) avec GROUP BY. "
    . "N'utilise aucune autre table.";

progressStep('sql', 'running');
$sql = validateSelectSql(mistralCall($sqlPrompt));
progressStep('sql', 'done', $sql);

progressStep('execute', 'running');
try {
    $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    fail('La requête SQL générée a échoué : ' . $e->getMessage(), 422);
}

if (count($rows) === 0) {
    fail('La requête SQL ne retourne aucune valeur.', 422);
}
progressStep('execute', 'done', count($rows) . ' valeurs calculées');

$valeursJson = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
if ($valeursJson === false) {
    fail("Impossible d'encoder les valeurs en JSON.", 500);
}
$valuesTsv = rowsToDelimited($rows, "\t");

progressStep('store', 'running');
try {
    $pdo = new PDO(
        "mysql:host=$servername;dbname=$dbname;charset=utf8mb4",
        $username,
        $password,
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        ]
    );
    $graphColumns = $pdo->query('SHOW COLUMNS FROM graphes')->fetchAll(PDO::FETCH_COLUMN);
} catch (PDOException $e) {
    fail('Base MySQL inaccessible ou table graphes absente.', 500);
}

foreach (['requete', 'valeurs'] as $requiredColumn) {
    if (!in_array($requiredColumn, $graphColumns, true)) {
        fail("Colonne graphes.$requiredColumn manquante. Exécute d'abord sql/add_graphes_requete_valeurs.sql.", 500);
    }
}

try {
    $pdo->beginTransaction();

    $insertData = [
        'titre' => 'nouveau graphe',
        'description' => $question,
        'type_graphe' => 'auto',
    ];
    if (in_array('question', $graphColumns, true)) {
        $insertData['question'] = $question;
    }
    if (in_array('utilisateur', $graphColumns, true)) {
        $insertData['utilisateur'] = $currentUserId;
    }

    $insertColumns = array_keys($insertData);
    $insertPlaceholders = array_map(
        static fn(string $column): string => ':' . $column,
        $insertColumns
    );
    $insertStmt = $pdo->prepare(
        'INSERT INTO graphes (' . implode(', ', $insertColumns) . ') VALUES (' . implode(', ', $insertPlaceholders) . ')'
    );
    $insertStmt->execute($insertData);

    $idGraphe = (int)$pdo->lastInsertId();
    $titre = 'graphe_' . $idGraphe;

    $updateStmt = $pdo->prepare(
        'UPDATE graphes SET titre = :titre, requete = :requete, valeurs = :valeurs WHERE id = :id'
    );
    $updateStmt->execute([
        ':titre' => $titre,
        ':requete' => $sql,
        ':valeurs' => $valeursJson,
        ':id' => $idGraphe,
    ]);

    $pdo->commit();
    progressStep('store', 'done');
} catch (Throwable $e) {
    if ($pdo->inTransaction()) {
        $pdo->rollBack();
    }
    fail('Erreur lors du stockage du graphe : ' . $e->getMessage(), 500);
}

$_SESSION['dernier_graphe'] = [
    'id' => $idGraphe,
    'titre' => $titre,
    'question' => $question,
    'donnees' => $donnees,
    'requete' => $sql,
    'valeurs' => $valeursJson,
];

$graphPrompt = "La requête SQL a déjà été exécutée sur les données. Ne refais aucun calcul et n'invente aucune valeur.\n"
    . "Demande initiale : " . $question . "\n"
    . "Requête déjà exécutée : " . $sql . "\n"
    . "Valeurs résultantes (TSV, première ligne = colonnes) :\n" . $valuesTsv . "\n"
    . "Produis uniquement une page HTML + JavaScript autonome qui affiche le graphe demandé à partir de ces valeurs. "
    . "N'affiche aucun tableau de valeurs en bas de page. "
    . "Correspondances obligatoires : « secteur », « secteurs », « camembert », « pie » => diagramme en secteurs avec pourcentages ; « histogramme », « barres » => barres verticales ; « courbe », « ligne » => courbe ; « aire » => aire. "
    . "Si la demande contient « secteur » ou « camembert », tu DOIS produire un pie chart, jamais un histogramme. "
    . "Pas de markdown, pas d'explication, pas de nouvelle requête SQL.";

progressStep('graph', 'running');
$graphHtml = extractHtml(mistralCall($graphPrompt));
if ($graphHtml === '') {
    fail('Mistral n’a retourné aucun HTML de graphe.', 502);
}
progressStep('graph', 'done');

ob_start();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Nouveau graphe</title>
    <style>
        .topbar { padding: 12px 16px; background: #ffffff; border-bottom: 1px solid #dddddd; font-family: Arial, sans-serif; display: flex; gap: 8px; align-items: center; }
        .topbar button, .topbar a.btnblue { padding: 8px 14px; background: #007bff; color: #ffffff; border: none; border-radius: 5px; cursor: pointer; text-decoration: none; font-size: 14px; }
        .topbar .secondary { background: #6c757d; }
        #graph-container table { display: none !important; }
        #graph-container { max-width: 80vw; max-height: 80vh; margin: 16px auto; overflow: auto; }
        #graph-container canvas, #graph-container svg, #graph-container img, #graph-container > div {
            max-width: 80vw !important;
            max-height: 80vh !important;
            width: auto !important;
            height: auto !important;
            object-fit: contain;
        }
        .modal { display: none; position: fixed; inset: 0; background: rgba(0,0,0,.35); align-items: center; justify-content: center; z-index: 9999; }
        .modal.show { display: flex; }
        .modal-card { background: #ffffff; padding: 20px; border-radius: 10px; width: 360px; font-family: Arial, sans-serif; }
        .modal-card input, .modal-card textarea { width: 100%; padding: 8px; margin: 6px 0 12px; border: 1px solid #dddddd; border-radius: 5px; }
        .modal-actions { display: flex; gap: 8px; justify-content: flex-end; }
        .modal-actions button { padding: 8px 14px; border: none; border-radius: 5px; cursor: pointer; }
        #btnConfirmSave { background: #007bff; color: #ffffff; }
        #btnCancelSave { background: #6c757d; color: #ffffff; }
    </style>
</head>
<body>
    <div class="topbar">
        <strong>Nouveau graphe</strong>
        <button type="button" id="btnSave">Enregistrer</button>
        <button type="button" id="btnBack" class="secondary">Retour</button>
        <a class="btnblue secondary" href="mesgraphes.php" id="linkMesGraphes">Mes graphes</a>
    </div>

    <div id="graph-container"><?= $graphHtml ?></div>

    <div id="saveModal" class="modal" role="dialog" aria-modal="true">
        <div class="modal-card">
            <h3>Enregistrer le graphe</h3>
            <label for="graphName">Nom</label>
            <input type="text" id="graphName" maxlength="255">
            <label for="graphDescription">Description</label>
            <textarea id="graphDescription" rows="3"></textarea>
            <div class="modal-actions">
                <button type="button" id="btnCancelSave">Annuler</button>
                <button type="button" id="btnConfirmSave">Enregistrer</button>
            </div>
        </div>
    </div>

    <script>
        const GRAPH_ID = <?= (int)$idGraphe ?>;
        let graphSaved = false;

        function captureImage() {
            const canvas = document.querySelector('#graph-container canvas') || document.querySelector('canvas');
            if (!canvas) return '';
            try { return canvas.toDataURL('image/png'); } catch (e) { return ''; }
        }

        async function deleteDraft() {
            const params = new URLSearchParams();
            params.append('id', String(GRAPH_ID));
            try {
                await fetch('delete_graph_draft.php', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                    body: params.toString(),
                    keepalive: true
                });
            } catch (e) {}
        }

        document.getElementById('btnBack').addEventListener('click', async function () {
            if (!graphSaved) { await deleteDraft(); }
            window.location.href = 'creer.html';
        });

        document.getElementById('linkMesGraphes').addEventListener('click', async function (event) {
            if (!graphSaved) {
                event.preventDefault();
                await deleteDraft();
                window.location.href = 'mesgraphes.php';
            }
        });

        window.addEventListener('beforeunload', function () {
            if (!graphSaved) { deleteDraft(); }
        });

        const modal = document.getElementById('saveModal');
        document.getElementById('btnSave').addEventListener('click', function () { modal.classList.add('show'); });
        document.getElementById('btnCancelSave').addEventListener('click', function () { modal.classList.remove('show'); });

        document.getElementById('btnConfirmSave').addEventListener('click', async function () {
            const name = document.getElementById('graphName').value.trim();
            const description = document.getElementById('graphDescription').value.trim();
            if (!name) { alert('Le nom est obligatoire.'); return; }
            const params = new URLSearchParams();
            params.append('id', String(GRAPH_ID));
            params.append('titre', name);
            params.append('description', description);
            params.append('image', captureImage());
            const response = await fetch('save_graph_meta.php', {
                method: 'POST',
                headers: { 'Content-Type': 'application/x-www-form-urlencoded' },
                body: params.toString()
            });
            const result = await response.json();
            if (!response.ok || !result.success) { alert(result.error || 'Erreur sauvegarde'); return; }
            graphSaved = true;
            modal.classList.remove('show');
            window.location.href = 'mesgraphes.php';
        });
    </script>
</body>
</html>
<?php
$finalHtml = ob_get_clean();

$versionSelect = in_array('version', $graphColumns, true) ? 'version' : '1 AS version';
$metaStmt = $pdo->prepare("SELECT date_creation, $versionSelect FROM graphes WHERE id = ?");
$metaStmt->execute([$idGraphe]);
$meta = $metaStmt->fetch();
$versionNumber = (int)($meta['version'] ?? 1);
$createdAt = (string)($meta['date_creation'] ?? date('Y-m-d H:i:s'));
$finalHtml = graphVersionApplyMetadata($finalHtml, $versionNumber, $createdAt);

$userId = (int)($_SESSION['user_id'] ?? 0);
if ($userId > 0) {
    try {
        $dir = graphStorageDir($userId, (int)$idGraphe);
        file_put_contents($dir . '/donnees.csv', $donnees);
        $savedHtml = "<!DOCTYPE html><html lang='fr'><head><meta charset='UTF-8'><style>table{display:none !important} body{margin:0;display:flex;align-items:center;justify-content:center;min-height:100vh;} canvas,svg,img,body>div{max-width:80vw !important;max-height:80vh !important;width:auto !important;height:auto !important;object-fit:contain;}</style></head><body>" . $graphHtml . "</body></html>";
        $savedHtml = graphVersionApplyMetadata($savedHtml, $versionNumber, $createdAt);
        file_put_contents($dir . '/graphe.html', $savedHtml);

        $graphColumns = $pdo->query('SHOW COLUMNS FROM graphes')->fetchAll(PDO::FETCH_COLUMN);
        if (in_array('utilisateur', $graphColumns, true)) {
            $stmtUser = $pdo->prepare('UPDATE graphes SET utilisateur = :utilisateur WHERE id = :id');
            $stmtUser->execute([':utilisateur' => $userId, ':id' => $idGraphe]);
        }
    } catch (Throwable $e) {
    }
}

if ($progressStream) {
    emitEvent('result', ['html' => $finalHtml]);
    exit;
}
header('Content-Type: text/html; charset=utf-8');
echo $finalHtml;
?>
