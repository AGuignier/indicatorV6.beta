<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';
require_once __DIR__ . '/flux_validation.php';
require_once __DIR__ . '/flux_collector.php';

$userId = fluxRequirePageUser();
$id = (int) ($_POST['id'] ?? $_GET['id'] ?? 0);
$existing = null;
if ($id > 0) {
    try {
        $existing = fluxFindFlux($id, $userId);
    } catch (FluxNotFoundException $error) {
        fluxSetFlash('error', $error->getMessage());
        header('Location: mesflux.php');
        exit();
    }
}

$values = $existing ?: [
    'nom' => '',
    'type' => '',
    'jdbc_driver' => 'mysql',
    'sftp_port' => 22,
    'frequence' => 'jour',
    'heure_collecte' => '02:00',
    'jour_semaine' => 1,
    'jour_mois' => 1,
    'mois_reference' => (int) fluxNow()->format('n'),
];
$errorMessage = null;

if (($_SERVER['REQUEST_METHOD'] ?? 'GET') === 'POST') {
    try {
        fluxVerifyCsrf();
        $data = fluxValidateFluxInput($_POST, $existing);
        $initialVersion = null;
        $upload = $_FILES['fichier_initial'] ?? null;
        if ($data['type'] === 'manuel' && is_array($upload) && (int) ($upload['error'] ?? UPLOAD_ERR_NO_FILE) !== UPLOAD_ERR_NO_FILE) {
            $initialVersion = fluxReadUploadedFile($upload);
        }
        $isCreation = $existing === null;
        $savedId = fluxSaveFlux($userId, $existing ? (int) $existing['id'] : null, $data, $initialVersion);
        $flashType = 'success';
        $flashMessage = ($existing ? 'Flux modifié.' : 'Flux créé.') . ($initialVersion !== null ? ' La version du fichier a été ajoutée.' : '');

        if ($isCreation && $data['type'] === 'sql') {
            try {
                $collection = fluxCollectNow($savedId, $userId);
                if ($collection['success']) {
                    $flashMessage = 'Flux créé avec la version ' . $collection['version'] . ' des données.';
                } else {
                    $flashType = 'error';
                    $flashMessage = 'Flux créé, mais la version 1 n’a pas pu être créée : ' . $collection['message'];
                }
            } catch (Throwable $error) {
                error_log($error->getMessage());
                $flashType = 'error';
                $flashMessage = 'Flux créé, mais la collecte initiale a échoué. Consultez le statut sur la carte du flux.';
            }
        }

        fluxSetFlash($flashType, $flashMessage);
        header('Location: mesflux.php');
        exit();
    } catch (InvalidArgumentException | FluxNotFoundException | FluxConfigurationException $error) {
        $errorMessage = $error->getMessage();
    } catch (Throwable $error) {
        error_log($error->getMessage());
        $errorMessage = 'Erreur lors de l’enregistrement du flux. Vérifiez la configuration du serveur puis réessayez.';
    }
    $values = array_merge($values, $_POST);
}

$isEdit = $existing !== null;
$selectedType = (string) ($values['type'] ?? '');
$value = static fn(string $field): string => fluxEscape((string) ($values[$field] ?? ''));
$selected = static fn(string $field, string $expected): string => (string) ($values[$field] ?? '') === $expected ? ' selected' : '';
$checked = static fn(string $expected): string => $selectedType === $expected ? ' checked' : '';
$months = [1 => 'Janvier', 2 => 'Février', 3 => 'Mars', 4 => 'Avril', 5 => 'Mai', 6 => 'Juin', 7 => 'Juillet', 8 => 'Août', 9 => 'Septembre', 10 => 'Octobre', 11 => 'Novembre', 12 => 'Décembre'];
$days = [1 => 'Lundi', 2 => 'Mardi', 3 => 'Mercredi', 4 => 'Jeudi', 5 => 'Vendredi', 6 => 'Samedi', 7 => 'Dimanche'];
?>
<!DOCTYPE html>
<html lang="fr">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?= $isEdit ? 'Modifier le flux' : 'Créer un flux' ?> - Indicator</title>
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0-beta3/css/all.min.css">
    <link rel="stylesheet" href="styles.css">
    <link rel="stylesheet" href="assets/flux.css">
    <script src="assets/flux-form.js" defer></script>
</head>
<body class="flux-page">
    <div class="sidebar">
        <?php include 'menu.php'; ?>
    </div>
    <main class="main-content">
        <div class="flux-header">
            <h1><?= $isEdit ? 'Modifier le flux' : 'Créer un flux' ?></h1>
            <a class="flux-button secondary" href="mesflux.php"><i class="fas fa-arrow-left"></i> Retour aux flux</a>
        </div>

        <?php if ($errorMessage): ?>
            <div class="flux-alert error" role="alert"><?= fluxEscape($errorMessage) ?></div>
        <?php endif; ?>

        <form class="flux-form" id="fluxForm" method="post" enctype="multipart/form-data">
            <input type="hidden" name="csrf_token" value="<?= fluxEscape(fluxCsrfToken()) ?>">
            <input type="hidden" name="id" value="<?= (int) $id ?>">
            <input type="hidden" name="type_change_confirme" id="type_change_confirme" value="0">

            <section class="flux-form-section">
                <div class="flux-field">
                    <label for="nom">Nom du flux</label>
                    <input id="nom" type="text" name="nom" value="<?= $value('nom') ?>" maxlength="255" required>
                </div>
                <span class="flux-field-label">Type de flux</span>
                <div class="flux-type-grid">
                    <label class="flux-type-option">
                        <input type="radio" name="type" value="manuel"<?= $checked('manuel') ?> required>
                        <span class="flux-type-content">
                            <i class="fas fa-file-upload" aria-hidden="true"></i>
                            <strong>Fichier ajouté manuellement</strong>
                            <small>Téléversez un fichier à chaque nouvelle version.</small>
                        </span>
                    </label>
                    <label class="flux-type-option">
                        <input type="radio" name="type" value="sftp"<?= $checked('sftp') ?> required>
                        <span class="flux-type-content">
                            <i class="fas fa-server" aria-hidden="true"></i>
                            <strong>Fichier déposé en SFTP</strong>
                            <small>Collectez périodiquement un fichier sur un serveur SFTP.</small>
                        </span>
                    </label>
                    <label class="flux-type-option">
                        <input type="radio" name="type" value="sql"<?= $checked('sql') ?> required>
                        <span class="flux-type-content">
                            <i class="fas fa-database" aria-hidden="true"></i>
                            <strong>Fichier créé par requête SQL</strong>
                            <small>Exécutez une requête SELECT via une connexion JDBC.</small>
                        </span>
                    </label>
                </div>
            </section>

            <section class="flux-form-section" data-flow-type="manuel" <?= $selectedType === 'manuel' ? '' : 'hidden' ?>>
                <h2>Fichier manuel</h2>
                <div class="flux-field">
                    <label for="fichier_initial"><?= $isEdit ? 'Ajouter une nouvelle version (facultatif)' : 'Ajouter le premier fichier (facultatif)' ?></label>
                    <input class="flux-file-input" id="fichier_initial" type="file" name="fichier_initial" accept=".csv,.tsv,.tab,.txt,.json,.xls,.xlsx">
                    <small>CSV, TSV, TXT, JSON, XLS ou XLSX · 5 Mo et 10 000 lignes maximum. Sans fichier, le flux sera créé sans version.</small>
                </div>
            </section>

            <section class="flux-form-section" data-flow-type="sftp" <?= $selectedType === 'sftp' ? '' : 'hidden' ?>>
                <h2>Connexion SFTP</h2>
                <div class="flux-field-row three">
                    <div class="flux-field">
                        <label for="sftp_hote">Serveur</label>
                        <input id="sftp_hote" type="text" name="sftp_hote" value="<?= $value('sftp_hote') ?>" placeholder="sftp.exemple.fr" maxlength="255" required>
                    </div>
                    <div class="flux-field">
                        <label for="sftp_port">Port</label>
                        <input id="sftp_port" type="number" name="sftp_port" value="<?= $value('sftp_port') ?>" min="1" max="65535" required>
                    </div>
                    <div class="flux-field">
                        <label for="sftp_utilisateur">Utilisateur</label>
                        <input id="sftp_utilisateur" type="text" name="sftp_utilisateur" value="<?= $value('sftp_utilisateur') ?>" maxlength="255" required>
                    </div>
                </div>
                <div class="flux-field">
                    <label for="sftp_mot_de_passe">Mot de passe</label>
                    <input id="sftp_mot_de_passe" type="password" name="sftp_mot_de_passe" autocomplete="new-password" placeholder="<?= $isEdit && $selectedType === 'sftp' && !empty($existing['sftp_mot_de_passe']) ? '••••••••' : '' ?>">
                    <?php if ($isEdit && $selectedType === 'sftp' && !empty($existing['sftp_mot_de_passe'])): ?>
                        <small class="flux-password-saved">Mot de passe enregistré et chiffré. Laisser vide pour le conserver ou saisir une valeur pour le remplacer.</small>
                    <?php endif; ?>
                </div>
                <div class="flux-field">
                    <label for="sftp_fichier">Chemin du fichier sur le serveur</label>
                    <input id="sftp_fichier" type="text" name="sftp_fichier" value="<?= $value('sftp_fichier') ?>" placeholder="/donnees/ventes.xlsx" maxlength="1000" required>
                </div>
            </section>

            <section class="flux-form-section" data-flow-type="sql" <?= $selectedType === 'sql' ? '' : 'hidden' ?>>
                <h2>Connexion JDBC et requête</h2>
                <div class="flux-field">
                    <label for="jdbc_driver">Driver JDBC</label>
                    <select id="jdbc_driver" name="jdbc_driver" required>
                        <?php foreach (fluxJdbcDriverDefinitions() as $driverKey => $driver): ?>
                            <option
                                value="<?= fluxEscape($driverKey) ?>"
                                data-prefix="<?= fluxEscape((string) $driver['prefix']) ?>"
                                data-placeholder="<?= fluxEscape((string) $driver['placeholder']) ?>"
                                <?= $selected('jdbc_driver', $driverKey) ?>
                            ><?= fluxEscape((string) $driver['label']) ?></option>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="flux-field">
                    <label for="jdbc_url">URL JDBC</label>
                    <input id="jdbc_url" type="text" name="jdbc_url" value="<?= $value('jdbc_url') ?>" placeholder="jdbc:postgresql://localhost:5432/indicator" maxlength="1000" required>
                </div>
                <div class="flux-field-row">
                    <div class="flux-field">
                        <label for="jdbc_utilisateur">Utilisateur</label>
                        <input id="jdbc_utilisateur" type="text" name="jdbc_utilisateur" value="<?= $value('jdbc_utilisateur') ?>" maxlength="255" required>
                    </div>
                    <div class="flux-field">
                        <label for="jdbc_mot_de_passe">Mot de passe</label>
                        <input id="jdbc_mot_de_passe" type="password" name="jdbc_mot_de_passe" autocomplete="new-password" placeholder="<?= $isEdit && $selectedType === 'sql' && !empty($existing['jdbc_mot_de_passe']) ? '••••••••' : '' ?>">
                        <?php if ($isEdit && $selectedType === 'sql' && !empty($existing['jdbc_mot_de_passe'])): ?>
                            <small class="flux-password-saved">Mot de passe enregistré et chiffré. Laisser vide pour le conserver ou saisir une valeur pour le remplacer.</small>
                        <?php endif; ?>
                    </div>
                </div>
                <div class="flux-field">
                    <label for="requete_sql">Requête SQL SELECT</label>
                    <textarea id="requete_sql" name="requete_sql" placeholder="SELECT date, categorie, montant FROM ventes" required><?= $value('requete_sql') ?></textarea>
                    <small>Une seule instruction SELECT ou WITH, sans commentaire ni instruction de modification.</small>
                </div>
            </section>

            <section class="flux-form-section" id="scheduleFields" <?= in_array($selectedType, ['sftp', 'sql'], true) ? '' : 'hidden' ?>>
                <h2>Fréquence de collecte</h2>
                <div class="flux-field-row three">
                    <div class="flux-field">
                        <label for="frequence">Fréquence</label>
                        <select id="frequence" name="frequence" required>
                            <?php foreach (['jour' => 'Jour', 'semaine' => 'Semaine', 'mois' => 'Mois', '2_mois' => '2 mois', '3_mois' => '3 mois', '4_mois' => '4 mois', '6_mois' => '6 mois', 'annee' => 'Année'] as $frequencyValue => $frequencyLabel): ?>
                                <option value="<?= $frequencyValue ?>"<?= $selected('frequence', $frequencyValue) ?>><?= $frequencyLabel ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flux-field">
                        <label for="heure_collecte">Heure de collecte</label>
                        <input id="heure_collecte" type="time" name="heure_collecte" value="<?= fluxEscape(substr((string) ($values['heure_collecte'] ?? '02:00'), 0, 5)) ?>" required>
                    </div>
                    <div class="flux-field" id="weekDayField">
                        <label for="jour_semaine">Jour dans la semaine</label>
                        <select id="jour_semaine" name="jour_semaine" required>
                            <?php foreach ($days as $dayValue => $dayLabel): ?>
                                <option value="<?= $dayValue ?>"<?= $selected('jour_semaine', (string) $dayValue) ?>><?= $dayLabel ?></option>
                            <?php endforeach; ?>
                        </select>
                    </div>
                    <div class="flux-field" id="monthDayField">
                        <label for="jour_mois">Jour dans le mois</label>
                        <input id="jour_mois" type="number" name="jour_mois" value="<?= $value('jour_mois') ?>" min="1" max="31" required>
                    </div>
                    <div class="flux-field" id="referenceMonthField">
                        <label for="mois_reference">Mois de référence</label>
                        <select id="mois_reference" name="mois_reference" required>
                            <?php foreach ($months as $monthValue => $monthLabel): ?>
                                <option value="<?= $monthValue ?>"<?= $selected('mois_reference', (string) $monthValue) ?>><?= $monthLabel ?></option>
                            <?php endforeach; ?>
                        </select>
                        <small>Sert de point de départ pour les fréquences de 2, 3, 4, 6 mois et annuelle.</small>
                    </div>
                </div>
            </section>

            <div class="flux-form-actions" id="fluxFormActions" <?= $selectedType === '' ? 'hidden' : '' ?>>
                <a class="flux-button secondary" href="mesflux.php">Annuler</a>
                <button class="flux-button" type="submit"><?= $isEdit ? 'Enregistrer les modifications' : 'Créer le flux' ?></button>
            </div>
        </form>
    </main>
    <script>
        window.fluxFormConfig = <?= json_encode([
            'edit' => $isEdit,
            'initialType' => $isEdit ? $existing['type'] : '',
            'hasSftpPassword' => $isEdit && !empty($existing['sftp_mot_de_passe']),
        ], JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT | JSON_UNESCAPED_UNICODE) ?>;
    </script>
</body>
</html>
