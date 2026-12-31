<?php
declare(strict_types=1);

require_once __DIR__ . '/analyse_repository.php';
require_once __DIR__ . '/report_bootstrap.php';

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
$reports = [];
$presentations = [];
$loadError = null;
try {
    $reports = listReports($userId);
    $statement = database()->prepare(
        'SELECT p.id, p.nom, p.date_creation FROM presentations p
         INNER JOIN utilisateur_presentation up ON up.id_presentation = p.id
         WHERE up.id_utilisateur = :idutilisateur ORDER BY p.date_creation DESC, p.id DESC'
    );
    $statement->execute(['idutilisateur' => $userId]);
    $presentations = $statement->fetchAll();
} catch (Throwable $error) {
    error_log($error->getMessage());
    $loadError = 'La liste des destinations n’a pas pu être chargée. Vous pouvez encore créer un nouveau rapport ou une nouvelle présentation.';
}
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
            <p><strong>Demande :</strong> <?= analyseEscape((string) $analysis['question']) ?></p>
            <div class="analysis-content"><?= $contentHtml ?></div>
        </article>

        <section class="analysis-insert-card">
            <h2>Insérer cette analyse</h2>
            <p class="analysis-form-help">Dans un rapport, cliquez ensuite sur « Enregistrer ». Dans une présentation, l’analyse est ajoutée comme slide autonome et conservée lors des prochaines modifications.</p>
            <?php if ($loadError): ?><p class="analyses-alert error"><?= analyseEscape($loadError) ?></p><?php endif; ?>
            <form method="get" action="page_rapport.php" class="analysis-insert-row">
                <input type="hidden" name="analyse" value="<?= (int) $analysis['id'] ?>">
                <label>Rapport
                    <select name="id">
                        <option value="">Nouveau rapport</option>
                        <?php foreach ($reports as $report): ?>
                            <option value="<?= (int) $report['id'] ?>"><?= analyseEscape((string) $report['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <button type="submit" class="analyses-button"><i class="fas fa-file-word"></i> Ouvrir et insérer</button>
            </form>
            <form method="post" action="inserer_analyse_presentation.php" class="analysis-insert-row">
                <input type="hidden" name="csrf_token" value="<?= analyseEscape(analyseCsrfToken()) ?>">
                <input type="hidden" name="id_analyse" value="<?= (int) $analysis['id'] ?>">
                <label>Présentation
                    <select name="id_presentation">
                        <option value="">Nouvelle présentation</option>
                        <?php foreach ($presentations as $presentation): ?>
                            <option value="<?= (int) $presentation['id'] ?>"><?= analyseEscape((string) $presentation['nom']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </label>
                <label>Nom si nouvelle
                    <input type="text" name="nom_presentation" maxlength="255" placeholder="Nom de la présentation">
                </label>
                <button type="submit" class="analyses-button"><i class="fas fa-file-powerpoint"></i> Insérer le slide</button>
            </form>
        </section>
    </main>
</body>
</html>
