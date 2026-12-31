<?php
declare(strict_types=1);

require_once __DIR__ . '/graph_version_tools.php';
require_once __DIR__ . '/flux_data.php';
require_once __DIR__ . '/analyse_html.php';

function analyseNormalizeData(string $data): string
{
    $trimmed = trim($data);
    if ($trimmed !== '' && in_array($trimmed[0], ['[', '{'], true)) {
        $parsed = fluxParseContent($data, 'analyse.json');

        return fluxRowsToTsv($parsed['colonnes'], $parsed['lignes']);
    }

    return $data;
}

function analyseMistralCall(string $prompt): string
{
    global $apiUrl, $apiKey;

    ob_start();
    try {
        require_once __DIR__ . '/init.php';
    } finally {
        ob_end_clean();
    }

    $payload = [
        'model' => 'mistral-small-latest',
        'messages' => [
            ['role' => 'user', 'content' => $prompt],
        ],
        'temperature' => 0.2,
    ];
    $jsonPayload = json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($jsonPayload === false) {
        throw new InvalidArgumentException('Erreur d’encodage de la requête Mistral : ' . json_last_error_msg());
    }
    if (!function_exists('curl_init')) {
        throw new RuntimeException('L’extension PHP cURL est requise pour appeler Mistral.');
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
        CURLOPT_CONNECTTIMEOUT => 15,
        CURLOPT_TIMEOUT => 120,
    ]);
    $response = curl_exec($ch);
    if ($response === false) {
        $error = curl_error($ch);
        curl_close($ch);
        throw new RuntimeException('Erreur lors de l’appel à Mistral : ' . $error);
    }
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    $result = json_decode((string) $response, true);
    if ($status >= 400 || !is_array($result)) {
        $message = '';
        if (is_array($result)) {
            if (isset($result['message']) && is_string($result['message'])) {
                $message = $result['message'];
            } elseif (isset($result['error']['message']) && is_string($result['error']['message'])) {
                $message = $result['error']['message'];
            } elseif (isset($result['error']) && is_string($result['error'])) {
                $message = $result['error'];
            }
        }
        throw new RuntimeException('Réponse Mistral invalide (HTTP ' . $status . ') ' . substr($message, 0, 300));
    }

    $content = $result['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') {
        throw new RuntimeException('Mistral n’a retourné aucun contenu exploitable.');
    }

    return $content;
}

function analyseGenerateAnalysis(string $data, string $question, ?callable $mistralCall = null): array
{
    $mistralCall = $mistralCall ?? 'analyseMistralCall';
    [$db, $columns, $rowCount] = graphVersionImportDataToSqlite(analyseNormalizeData($data));
    $sample = $db->query('SELECT * FROM donnees LIMIT 5')->fetchAll(PDO::FETCH_ASSOC);
    $columnList = implode(', ', array_map(
        static fn(string $column): string => $column . ' TEXT',
        $columns
    ));
    $sampleJson = json_encode($sample, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    $sqlPrompt = "Tu prépares une analyse de données, pas un graphique.\n"
        . "Génère une seule requête SQL SQLite SELECT en lecture seule pour répondre à la demande.\n"
        . "Table unique : donnees\nColonnes : " . $columnList . "\n"
        . "Exemples de lignes (JSON) : " . $sampleJson . "\n"
        . "Demande utilisateur : " . $question . "\n"
        . "Utilise uniquement la table donnees et ses colonnes. Pour les classements et les causes principales, utilise les comptages, GROUP BY, ORDER BY et LIMIT appropriés. "
        . "Réponds uniquement avec le SELECT SQL, sans markdown, sans commentaire et sans point-virgule final.";

    try {
        $sql = graphVersionValidateSelectSql($mistralCall($sqlPrompt));
        $rows = $db->query($sql)->fetchAll(PDO::FETCH_ASSOC);
    } catch (PDOException $error) {
        throw new InvalidArgumentException('La requête générée pour l’analyse a échoué : ' . $error->getMessage());
    }
    if ($rows === []) {
        throw new InvalidArgumentException('La requête d’analyse ne retourne aucune valeur.');
    }

    $valuesJson = json_encode($rows, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    if ($valuesJson === false) {
        throw new RuntimeException('Impossible d’encoder les résultats de l’analyse.');
    }
    $analysisPrompt = "Tu es un analyste de données. Rédige une analyse en français à partir des résultats ci-dessous.\n"
        . "Demande initiale : " . $question . "\n"
        . "Nombre de lignes sources importées : " . $rowCount . "\n"
        . "Requête exécutée : " . $sql . "\n"
        . "Résultats (JSON) : " . $valuesJson . "\n"
        . "Produis une analyse rédigée et directement exploitable dans un rapport ou une présentation : dégage les chiffres importants, les classements, les tendances et les points d’attention demandés. Ne invente aucune valeur absente des résultats et signale les limites si nécessaire.\n"
        . "Ne répète ni la demande initiale ni la requête SQL dans le résultat.\n"
        . "Ne produis surtout pas un graphique : aucun canvas, SVG, JavaScript, script, iframe ou code de visualisation.\n"
        . "Réponds uniquement avec un fragment HTML, sans balise html, head ou body et sans markdown. Utilise uniquement des titres h1/h2/h3, paragraphes, listes, citations et tableaux simples avec leurs lignes et cellules. N’utilise aucun style ni attribut événement.";

    return [
        'requete' => $sql,
        'resultats' => $valuesJson,
        'contenu_html' => analyseSanitizeHtml($mistralCall($analysisPrompt)),
    ];
}
