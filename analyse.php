<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequirePageUser();
$id = (int) ($_GET['id'] ?? 0);
$existing = null;
if ($id > 0) {
    try {
        $existing = analyseFindAnalysis($id, $userId);
    } catch (AnalyseNotFoundException $error) {
        analyseSetFlash('error', $error->getMessage());
        header('Location: mesanalyse.php');
        exit();
    }
}

$values = $existing ?: ['nom' => '', 'question' => '', 'donnees' => ''];
$remembered = analyseConsumeForm();
if (is_array($remembered) && (int) ($remembered['id'] ?? 0) === $id) {
    $values = array_merge($values, $remembered);
}
$flash = analyseConsumeFlash();
$isEdit = $existing !== null;
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Modifier une analyse' : 'Créer une analyse' ?> - Indicator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="assets/analyses.css">
    <script src="assets/data-import.js" defer></script>
    <script src="assets/analyse-form.js" defer></script>
</head>
<body class="analyses-page">
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>
    <main class="main-content">
        <a class="analysis-back" href="mesanalyse.php">← Retour</a>
        <div class="analyses-header">
            <div>
                <h1>Outil d'Analyse de Données</h1>
                <p class="analysis-subtitle">Analyses</p>
            </div>
        </div>

        <?php if ($flash): ?>
            <div class="analyses-alert <?= $flash['type'] === 'success' ? '' : 'error' ?>" role="alert">
                <?= analyseEscape((string) $flash['message']) ?>
            </div>
        <?php endif; ?>

        <section class="analysis-form-card">
            <form action="traitement_analyse.php" method="post" id="analysisForm">
                <input type="hidden" name="csrf_token" value="<?= analyseEscape(analyseCsrfToken()) ?>">
                <input type="hidden" name="id" value="<?= $id ?>">
                <label class="analysis-field" for="nom">Nom de l’analyse
                    <input type="text" id="nom" name="nom" maxlength="255" required value="<?= analyseEscape((string) ($values['nom'] ?? '')) ?>" placeholder="Ex. Principaux motifs de non-conformité">
                </label>
                <label class="analysis-field" for="data">Jeu de données
                    <textarea id="data" name="donnees" data-role="data" required placeholder="Collez vos données ou chargez un fichier CSV, TSV, JSON, XLS ou XLSX"><?= analyseEscape((string) ($values['donnees'] ?? '')) ?></textarea>
                </label>
                <div class="analysis-file-row">
                    <label for="data_file">Charger fichier</label>
                    <input type="file" id="data_file" accept=".txt,.csv,.tsv,.tab,.json,.md,.xls,.xlsx">
                    <span>ou récupérer un flux</span>
                    <select id="flux_source" aria-label="Récupérer un flux">
                        <option value="">Choisir un flux…</option>
                    </select>
                    <span id="flux_status" role="status" aria-live="polite"></span>
                </div>
                <label class="analysis-field" for="question">Quelle analyse souhaitez-vous ?
                    <textarea id="question" name="question" required placeholder="Ex. Donne-moi les 5 premières causes de non-conformité, ou classe les non-conformités selon les thèmes suivants…"><?= analyseEscape((string) ($values['question'] ?? '')) ?></textarea>
                </label>
                <p class="analysis-form-help">Mistral analyse les données et rédige une réponse en HTML avec des titres, du texte, des listes et des tableaux. Aucun graphique n’est généré. Le résultat pourra être inséré dans un rapport ou une présentation.</p>
                <button type="submit" class="analyses-button" id="analysisSubmit"><?= $isEdit ? 'Enregistrer et relancer l’analyse' : 'Lancer l’analyse' ?></button>
            </form>
        </section>
    </main>
</body>
</html>
