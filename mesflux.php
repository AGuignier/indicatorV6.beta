<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';

$userId = fluxRequirePageUser();
$flash = fluxConsumeFlash();
$loadError = null;
$items = [];
try {
    $items = fluxListFlux($userId);
} catch (Throwable $error) {
    error_log($error->getMessage());
    $loadError = 'Impossible de charger les flux. Vérifiez que la migration sql/create_flux.sql a été exécutée.';
}
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Mes flux - Indicator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="assets/flux.css">
</head>
<body class="flux-page">
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>
    <main class="main-content">
        <div class="flux-header">
            <h1>Mes flux</h1>
            <a class="flux-button" href="flux.php"><i class="fas fa-plus"></i> Créer un flux</a>
        </div>

        <?php if ($flash): ?>
            <div class="flux-alert <?= $flash['type'] === 'success' ? 'success' : 'error' ?>" role="status">
                <?= fluxEscape((string) $flash['message']) ?>
            </div>
        <?php endif; ?>
        <?php if ($loadError): ?>
            <div class="flux-alert error" role="alert"><?= fluxEscape($loadError) ?></div>
        <?php elseif ($items === []): ?>
            <div class="flux-empty">Aucun flux créé. Cliquez sur « Créer un flux » pour ajouter une source de données.</div>
        <?php else: ?>
            <section class="flux-grid" aria-label="Liste des flux">
                <?php foreach ($items as $flux): ?>
                    <article class="flux-card">
                        <header class="flux-card-header">
                            <div>
                                <h2><?= fluxEscape((string) $flux['nom']) ?></h2>
                                <p><?= fluxEscape(fluxTypeLabel((string) $flux['type'])) ?></p>
                            </div>
                            <div class="flux-card-icon" aria-hidden="true">
                                <i class="fas <?= $flux['type'] === 'manuel' ? 'fa-file-upload' : ($flux['type'] === 'sftp' ? 'fa-server' : 'fa-database') ?>"></i>
                            </div>
                        </header>
                        <div class="flux-card-body">
                            <p><?= fluxEscape(fluxScheduleDescription($flux)) ?></p>
                            <p><strong>Versions :</strong> <?= (int) $flux['nb_versions'] ?></p>
                            <?php if ($flux['type'] !== 'manuel'): ?>
                                <p><strong>Prochaine collecte :</strong> <?= fluxEscape(fluxFormatDate($flux['prochaine_collecte'])) ?></p>
                            <?php endif; ?>
                            <?php if ($flux['dernier_statut']): ?>
                                <span class="flux-status <?= $flux['dernier_statut'] === 'succes' ? 'success' : 'error' ?>">
                                    <?= $flux['dernier_statut'] === 'succes' ? 'Dernière collecte réussie' : 'Dernière collecte en erreur' ?>
                                </span>
                                <?php if ($flux['derniere_erreur']): ?>
                                    <p><?= fluxEscape((string) $flux['derniere_erreur']) ?></p>
                                <?php endif; ?>
                            <?php endif; ?>
                        </div>
                        <footer class="flux-card-actions<?= $flux['type'] !== 'manuel' ? ' with-collection' : '' ?>">
                            <a class="flux-button secondary" href="flux.php?id=<?= (int) $flux['id'] ?>">Modifier</a>
                            <button
                                type="button"
                                class="flux-button secondary"
                                data-flux-versions
                                data-flux-id="<?= (int) $flux['id'] ?>"
                                data-flux-name="<?= fluxEscape((string) $flux['nom']) ?>"
                                data-flux-type="<?= fluxEscape((string) $flux['type']) ?>"
                            >Versions (<?= (int) $flux['nb_versions'] ?>)</button>
                            <?php if ($flux['type'] !== 'manuel'): ?>
                                <form method="post" action="flux_collect.php">
                                    <input type="hidden" name="csrf_token" value="<?= fluxEscape(fluxCsrfToken()) ?>">
                                    <input type="hidden" name="id" value="<?= (int) $flux['id'] ?>">
                                    <button type="submit" class="flux-button" title="Exécuter une collecte maintenant">
                                        <i class="fas fa-sync-alt"></i> Collecter
                                    </button>
                                </form>
                            <?php endif; ?>
                            <form method="post" action="flux_actions.php" data-flux-delete data-flux-name="<?= fluxEscape((string) $flux['nom']) ?>">
                                <input type="hidden" name="csrf_token" value="<?= fluxEscape(fluxCsrfToken()) ?>">
                                <input type="hidden" name="action" value="delete">
                                <input type="hidden" name="id" value="<?= (int) $flux['id'] ?>">
                                <button type="submit" class="flux-button danger">Supprimer</button>
                            </form>
                        </footer>
                    </article>
                <?php endforeach; ?>
            </section>
        <?php endif; ?>
    </main>

    <div class="flux-modal" id="versionsModal" hidden>
        <section class="flux-panel" role="dialog" aria-modal="true" aria-labelledby="versionsTitle" tabindex="-1">
            <header class="flux-panel-header">
                <div>
                    <p id="versionsContext"></p>
                    <h2 id="versionsTitle">Versions du jeu de données</h2>
                </div>
                <button class="flux-close" type="button" data-close-flux="versionsModal" aria-label="Fermer">×</button>
            </header>
            <ul class="flux-version-list" id="fluxVersionsList"></ul>
            <form class="flux-add-version" id="addVersionForm" hidden>
                <h3>Ajouter une version manuelle</h3>
                <div class="flux-field">
                    <label for="versionFile">Fichier CSV, TSV, TXT, JSON, XLS ou XLSX · 5 Mo maximum</label>
                    <input class="flux-file-input" id="versionFile" type="file" name="fichier" accept=".csv,.tsv,.tab,.txt,.json,.xls,.xlsx" required>
                </div>
                <button class="flux-button" type="submit"><i class="fas fa-plus"></i> Ajouter</button>
            </form>
        </section>
    </div>

    <div class="flux-modal" id="dataModal" hidden>
        <section class="flux-panel wide" role="dialog" aria-modal="true" aria-labelledby="dataTitle" tabindex="-1">
            <header class="flux-panel-header">
                <div>
                    <p id="dataContext"></p>
                    <h2 id="dataTitle">Données</h2>
                </div>
                <button class="flux-close" type="button" data-close-flux="dataModal" aria-label="Fermer">×</button>
            </header>
            <div class="flux-table-wrapper">
                <table class="flux-data-table">
                    <thead id="fluxDataHead"></thead>
                    <tbody id="fluxDataBody"></tbody>
                </table>
            </div>
            <p class="flux-table-note" id="fluxDataNote"></p>
        </section>
    </div>

    <div class="flux-toast" id="fluxToast" role="status" aria-live="polite" hidden></div>
    <script>
        window.fluxCsrf = <?= json_encode(fluxCsrfToken(), JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;
    </script>
    <script src="assets/mesflux.js"></script>
</body>
</html>
