<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';

$userId = analyseRequirePageUser();
$flash = analyseConsumeFlash();
$items = [];
$loadError = null;
try {
    $items = analyseListAnalyses($userId);
} catch (Throwable $error) {
    error_log($error->getMessage());
    $loadError = 'Impossible de charger les analyses. Vérifiez que la migration sql/create_analyses.sql a été exécutée.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes analyses - Indicator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="assets/analyses.css">
</head>
<body class="analyses-page">
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>
    <main class="main-content">
        <div class="analyses-header">
            <h1>Mes analyses</h1>
            <a class="analyses-button" href="analyse.php"><i class="fas fa-plus"></i> Créer une analyse</a>
        </div>

        <?php if ($flash): ?>
            <div class="analyses-alert <?= $flash['type'] === 'success' ? '' : 'error' ?>" role="status">
                <?= analyseEscape((string) $flash['message']) ?>
            </div>
        <?php endif; ?>
        <?php if ($loadError): ?>
            <div class="analyses-alert error" role="alert"><?= analyseEscape($loadError) ?></div>
        <?php elseif ($items === []): ?>
            <div class="analyses-empty">Aucune analyse créée. Cliquez sur « Créer une analyse » pour analyser un jeu de données.</div>
        <?php else: ?>
            <section class="analyses-grid" aria-label="Liste des analyses">
                <?php foreach ($items as $analysis): ?>
                    <article class="analysis-card">
                        <h2><?= analyseEscape((string) $analysis['nom']) ?></h2>
                        <p class="analysis-card-question"><?= analyseEscape((string) $analysis['question']) ?></p>
                        <p class="analysis-card-date">Modifiée le <?= analyseEscape(analyseFormatDate((string) $analysis['date_modification'])) ?></p>
                        <footer class="analysis-card-actions">
                            <a class="analyses-button" href="voir_analyse.php?id=<?= (int) $analysis['id'] ?>">Voir</a>
                            <a class="analyses-button secondary" href="analyse.php?id=<?= (int) $analysis['id'] ?>">Modifier</a>
                            <form method="post" action="analyse_actions.php" onsubmit="return confirm('Voulez-vous vraiment supprimer cette analyse ?');">
                                <input type="hidden" name="csrf_token" value="<?= analyseEscape(analyseCsrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $analysis['id'] ?>">
                                <button type="submit" class="analyses-button danger">Supprimer</button>
                            </form>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>
</body>
</html>
