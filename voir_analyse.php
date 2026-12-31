<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequirePageUser();
$id = (int) ($_GET['id'] ?? 0);
try {
    $analysis = analyseFindAnalysis($id, $userId);
    $contentHtml = analyseSanitizeHtml((string) $analysis['contenu_html']);
} catch (AnalyseNotFoundException $error) {
    http_response_code(404);
    exit(analyseEscape($error->getMessage()));
}

$flash = analyseConsumeFlash();
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= analyseEscape((string) $analysis['nom']) ?> - Indicator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="assets/analyses.css">
</head>
<body class="analyses-page">
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>
    <main class="main-content">
        <a class="analysis-back" href="mesanalyse.php">← Retour</a>
        <?php if ($flash): ?>
            <div class="analyses-alert <?= $flash['type'] === 'success' ? '' : 'error' ?>" role="status"><?= analyseEscape((string) $flash['message']) ?></div>
        <?php endif; ?>
        <article class="analysis-view-card">
            <div class="analyses-header">
                <div>
                    <h1><?= analyseEscape((string) $analysis['nom']) ?></h1>
                    <p class="analysis-card-date">Modifiée le <?= analyseEscape(analyseFormatDate((string) $analysis['date_modification'])) ?></p>
                </div>
                <div class="analysis-actions">
                    <a class="analyses-button secondary" href="analyse.php?id=<?= (int) $analysis['id'] ?>">Modifier</a>
                    <form method="post" action="analyse_actions.php" onsubmit="return confirm('Voulez-vous vraiment supprimer cette analyse ?');">
                        <input type="hidden" name="csrf_token" value="<?= analyseEscape(analyseCsrfToken()) ?>">
                        <input type="hidden" name="action" value="delete">
                        <input type="hidden" name="id" value="<?= (int) $analysis['id'] ?>">
                        <button type="submit" class="analyses-button danger">Supprimer</button>
                    </form>
                </div>
            </div>
            <div class="analysis-content"><?= $contentHtml ?></div>
        </article>

        <section class="analysis-insert-card">
            <h2>Enregistrer le texte HTML</h2>
            <p class="analysis-form-help">Modifiez si nécessaire le HTML de l’analyse. Il pourra ensuite être inséré dans le module Rapport depuis le bouton +.</p>
            <form method="post" action="analyse_actions.php">
                <input type="hidden" name="csrf_token" value="<?= analyseEscape(analyseCsrfToken()) ?>">
                <input type="hidden" name="action" value="save_html">
                <input type="hidden" name="id" value="<?= (int) $analysis['id'] ?>">
                <label class="analysis-field" for="analysis-html">Texte HTML de l’analyse
                    <textarea id="analysis-html" name="contenu_html" rows="18" spellcheck="false" required><?= analyseEscape($contentHtml) ?></textarea>
                </label>
                <button type="submit" class="analyses-button"><i class="fas fa-save" aria-hidden="true"></i> Enregistrer</button>
            </form>
        </section>
    </main>
</body>
</html>
