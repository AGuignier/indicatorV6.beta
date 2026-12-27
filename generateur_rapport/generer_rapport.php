<?php
declare(strict_types=1);

/*
 * Générateur de rapport Word.
 * Prérequis : PHP 8.1+, extensions curl, fileinfo, zip et Composer.
 * Installation : composer install
 * Configuration : définir OPENAI_API_KEY dans l'environnement du serveur.
 */

require __DIR__ . '/vendor/autoload.php';

use PhpOffice\PhpWord\PhpWord;
use PhpOffice\PhpWord\IOFactory;
use PhpOffice\PhpWord\Shared\Html;

const MAX_FILE_SIZE = 10485760; // 10 Mo
const MAX_DATA_CHARS = 120000;

function fail(string $message, int $status = 400): never {
    http_response_code($status);
    echo '<!doctype html><html lang="fr"><meta charset="utf-8"><title>Erreur</title>';
    echo '<body style="font-family:Arial,sans-serif;max-width:800px;margin:40px auto;padding:20px">';
    echo '<h1>Impossible de générer le rapport</h1><p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
    echo '<p><a href="index.html">Retour au formulaire</a></p></body></html>';
    exit;
}

function readUploadedText(string $field, array $allowedExtensions): string {
    if (!isset($_FILES[$field]) || $_FILES[$field]['error'] === UPLOAD_ERR_NO_FILE) {
        return '';
    }
    $f = $_FILES[$field];
    if ($f['error'] !== UPLOAD_ERR_OK) fail("Échec de l'envoi du fichier (code " . $f['error'] . ").");
    if ($f['size'] > MAX_FILE_SIZE) fail('Un fichier dépasse la limite de 10 Mo.');
    $ext = strtolower(pathinfo($f['name'], PATHINFO_EXTENSION));
    if (!in_array($ext, $allowedExtensions, true)) fail('Extension de fichier non autorisée : .' . $ext);
    if ($ext === 'docx') {
        $doc = IOFactory::load($f['tmp_name'], 'Word2007');
        $parts = [];
        foreach ($doc->getSections() as $section) {
            foreach ($section->getElements() as $element) {
                if (method_exists($element, 'getText')) {
                    $txt = $element->getText();
                    if (is_string($txt) && trim($txt) !== '') $parts[] = $txt;
                } elseif (method_exists($element, 'getRows')) {
                    foreach ($element->getRows() as $row) {
                        foreach ($row->getCells() as $cell) {
                            foreach ($cell->getElements() as $cellElement) {
                                if (method_exists($cellElement, 'getText')) {
                                    $txt = $cellElement->getText();
                                    if (is_string($txt) && trim($txt) !== '') $parts[] = $txt;
                                }
                            }
                        }
                    }
                }
            }
        }
        return implode("\n", $parts);
    }
    $content = file_get_contents($f['tmp_name']);
    if ($content === false) fail('Lecture du fichier impossible.');
    if (!mb_check_encoding($content, 'UTF-8')) {
        $content = mb_convert_encoding($content, 'UTF-8', 'auto');
    }
    return $content;
}

function extractDocxTemplateText(string $path): string {
    $doc = IOFactory::load($path, 'Word2007');
    $lines = [];
    foreach ($doc->getSections() as $section) {
        foreach ($section->getElements() as $element) {
            if (method_exists($element, 'getText')) {
                $txt = $element->getText();
                if (is_string($txt) && trim($txt) !== '') $lines[] = $txt;
            } elseif (method_exists($element, 'getRows')) {
                foreach ($element->getRows() as $row) {
                    $cells = [];
                    foreach ($row->getCells() as $cell) {
                        $cellParts = [];
                        foreach ($cell->getElements() as $cellElement) {
                            if (method_exists($cellElement, 'getText')) {
                                $txt = $cellElement->getText();
                                if (is_string($txt) && trim($txt) !== '') $cellParts[] = $txt;
                            }
                        }
                        $cells[] = implode(' ', $cellParts);
                    }
                    $lines[] = implode(' | ', $cells);
                }
            }
        }
    }
    return implode("\n", $lines);
}

function callOpenAI(string $apiKey, string $prompt, string $template, string $data): string {
    $system = "Tu es un rédacteur et analyste de rapports. Rédige en français un rapport exploitable à partir du modèle fourni. "
        . "Le texte entre parenthèses dans le modèle représente des instructions à exécuter et ne doit généralement pas apparaître tel quel dans le rapport final. "
        . "Respecte l'ordre et les titres du modèle autant que possible. Applique strictement les filtres demandés. "
        . "N'invente aucune donnée : indique explicitement quand une information manque ou quand une conclusion n'est pas étayée. "
        . "Si des chiffres sont calculés, explique brièvement la méthode. Retourne uniquement le contenu du rapport, en Markdown simple, sans commentaire sur ta démarche.";
    $user = "CONSIGNES DE FILTRAGE ET DE RÉDACTION :\n" . $prompt
        . "\n\nTEXTE EXTRAIT DU MODÈLE WORD :\n" . $template
        . "\n\nJEU DE DONNÉES :\n" . $data;

    $payload = [
        'model' => getenv('OPENAI_MODEL') ?: 'gpt-4.1-mini',
        'messages' => [
            ['role' => 'system', 'content' => $system],
            ['role' => 'user', 'content' => $user],
        ],
        'temperature' => 0.2,
    ];
    $ch = curl_init('https://api.openai.com/v1/chat/completions');
    curl_setopt_array($ch, [
        CURLOPT_POST => true,
        CURLOPT_RETURNTRANSFER => true,
        CURLOPT_HTTPHEADER => [
            'Content-Type: application/json',
            'Authorization: Bearer ' . $apiKey,
        ],
        CURLOPT_POSTFIELDS => json_encode($payload, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES),
        CURLOPT_CONNECTTIMEOUT => 20,
        CURLOPT_TIMEOUT => 180,
    ]);
    $response = curl_exec($ch);
    $curlError = curl_error($ch);
    $status = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    if ($response === false) fail('Erreur de connexion à l’API : ' . $curlError, 502);
    $json = json_decode($response, true);
    if ($status < 200 || $status >= 300) {
        $detail = $json['error']['message'] ?? ('HTTP ' . $status);
        fail('Erreur renvoyée par l’API : ' . $detail, 502);
    }
    $content = $json['choices'][0]['message']['content'] ?? '';
    if (!is_string($content) || trim($content) === '') fail('La réponse de l’API est vide.', 502);
    return $content;
}

function addMarkdownToWord(PhpWord $word, string $markdown): void {
    $section = $word->addSection();
    $lines = preg_split('/\R/u', $markdown) ?: [];
    $inList = false;
    foreach ($lines as $line) {
        $line = trim($line);
        if ($line === '') { $inList = false; continue; }
        if (preg_match('/^#{1,1}\s+(.+)$/u', $line, $m)) {
            $section->addTitle(stripFormatting($m[1]), 1); $inList = false; continue;
        }
        if (preg_match('/^#{2,2}\s+(.+)$/u', $line, $m)) {
            $section->addTitle(stripFormatting($m[1]), 2); $inList = false; continue;
        }
        if (preg_match('/^#{3,6}\s+(.+)$/u', $line, $m)) {
            $section->addTitle(stripFormatting($m[1]), 3); $inList = false; continue;
        }
        if (preg_match('/^[-*]\s+(.+)$/u', $line, $m)) {
            $section->addListItem(stripFormatting($m[1]), 0, ['name' => 'Arial', 'size' => 10], ['listType' => \PhpOffice\PhpWord\Style\ListItem::TYPE_BULLET]);
            $inList = true; continue;
        }
        if (preg_match('/^\d+[.)]\s+(.+)$/u', $line, $m)) {
            $section->addListItem(stripFormatting($m[1]), 0, ['name' => 'Arial', 'size' => 10], ['listType' => \PhpOffice\PhpWord\Style\ListItem::TYPE_NUMBER]);
            $inList = true; continue;
        }
        $section->addText(stripFormatting($line), ['name' => 'Arial', 'size' => 10], ['spaceAfter' => 6]);
        $inList = false;
    }
}

function stripFormatting(string $text): string {
    $text = preg_replace('/\*\*(.*?)\*\*/u', '$1', $text) ?? $text;
    $text = preg_replace('/(?<!\*)\*(.*?)\*(?!\*)/u', '$1', $text) ?? $text;
    return trim($text);
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') fail('Utilisez le formulaire pour envoyer les données.', 405);

$apiKey = getenv('OPENAI_API_KEY');
if (!$apiKey) fail('La clé OPENAI_API_KEY n’est pas configurée sur le serveur.', 500);

$prompt = trim((string)($_POST['prompt'] ?? ''));
$pastedData = trim((string)($_POST['data'] ?? ''));
if ($prompt === '') fail('Veuillez renseigner les consignes de filtrage.');

$templateUpload = $_FILES['template_file'] ?? null;
if (!$templateUpload || $templateUpload['error'] !== UPLOAD_ERR_OK) fail('Veuillez sélectionner un modèle Word .docx.');
if ($templateUpload['size'] > MAX_FILE_SIZE) fail('Le modèle Word dépasse 10 Mo.');
if (strtolower(pathinfo($templateUpload['name'], PATHINFO_EXTENSION)) !== 'docx') fail('Le modèle doit être au format .docx.');

try {
    $templateText = extractDocxTemplateText($templateUpload['tmp_name']);
} catch (Throwable $e) {
    fail('Impossible de lire le modèle Word. Vérifiez que le fichier .docx est valide.');
}

$fileData = readUploadedText('data_file', ['txt','csv','tsv','json','md','docx']);
$data = trim($pastedData . ($pastedData !== '' && $fileData !== '' ? "\n\n" : '') . $fileData);
if ($data === '') fail('Collez des données ou joignez un fichier de données.');
if (mb_strlen($data, 'UTF-8') > MAX_DATA_CHARS) fail('Le jeu de données dépasse la limite de traitement (120 000 caractères). Réduisez ou préfiltrez les données.');

try {
    $report = callOpenAI($apiKey, $prompt, $templateText, $data);
    $word = new PhpWord();
    $word->setDefaultFontName('Arial');
    $word->setDefaultFontSize(10);
    $word->addTitleStyle(1, ['name'=>'Arial','size'=>18,'bold'=>true,'color'=>'2471A3'], ['spaceAfter'=>300]);
    $word->addTitleStyle(2, ['name'=>'Arial','size'=>14,'bold'=>true,'color'=>'2471A3'], ['spaceBefore'=>200,'spaceAfter'=>120]);
    $word->addTitleStyle(3, ['name'=>'Arial','size'=>12,'bold'=>true,'color'=>'333333'], ['spaceBefore'=>150,'spaceAfter'=>80]);
    addMarkdownToWord($word, $report);

    $outDir = __DIR__ . '/utilisateur/rapport';
    if (!is_dir($outDir) && !mkdir($outDir, 0750, true) && !is_dir($outDir)) fail('Impossible de créer le dossier de sortie.', 500);
    if (!is_writable($outDir)) fail('Le dossier utilisateur/rapport/ n’est pas accessible en écriture.', 500);
    $filename = 'rapport_' . date('Ymd_His') . '_' . bin2hex(random_bytes(3)) . '.docx';
    $fullPath = $outDir . DIRECTORY_SEPARATOR . $filename;
    IOFactory::createWriter($word, 'Word2007')->save($fullPath);
    $relativePath = 'utilisateur/rapport/' . $filename;
    ?>
    <!doctype html><html lang="fr"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
    <title>Rapport généré</title><style>body{font:16px Arial,sans-serif;max-width:800px;margin:50px auto;padding:20px;background:#f9f9f9;color:#333}.card{background:#fff;padding:28px;border-radius:10px;box-shadow:0 4px 12px #0001}h1{color:#3498db}a,button{display:inline-block;background:#3498db;color:#fff;padding:12px 18px;border-radius:7px;text-decoration:none;border:0}small{color:#666}</style></head><body><div class="card">
    <h1>Rapport Word généré</h1><p>Le rapport a été créé et enregistré sur le serveur.</p>
    <p><strong>Fichier :</strong> <?= htmlspecialchars($filename, ENT_QUOTES, 'UTF-8') ?></p>
    <p><strong>Chemin serveur :</strong> <code><?= htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8') ?></code></p>
    <p><a href="<?= htmlspecialchars($relativePath, ENT_QUOTES, 'UTF-8') ?>" download>Télécharger le rapport Word</a></p>
    <p><a href="index.html">Créer un autre rapport</a></p>
    <small>Si le lien de téléchargement ne fonctionne pas, configurez le serveur pour servir ce dossier ou ajoutez un script de téléchargement contrôlé.</small>
    </div></body></html>
    <?php
} catch (Throwable $e) {
    error_log('Génération rapport : ' . $e->getMessage());
    fail('Une erreur inattendue est survenue pendant la génération du rapport. Consultez les journaux PHP du serveur.', 500);
}
