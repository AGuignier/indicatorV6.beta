<?php
declare(strict_types=1);

require_once __DIR__ . '/../flux_repository.php';

$databaseName = getenv('DB_NAME') ?: '';
if (getenv('FLUX_TEST_DATABASE') !== '1' || !str_ends_with($databaseName, '_test')) {
    fwrite(STDERR, 'Test refusé : utilisez FLUX_TEST_DATABASE=1 et une base DB_NAME dont le nom se termine par _test.' . PHP_EOL);
    exit(2);
}

$userId = random_int(900000, 999999);
$created = [];

function fluxIntegrationSame($expected, $actual, string $message): void
{
    if ($expected !== $actual) {
        throw new RuntimeException($message . ' : ' . var_export($actual, true));
    }
}

try {
    $manual = fluxValidateFluxInput(['nom' => 'Flux manuel test', 'type' => 'manuel'], null);
    $firstFile = fluxParseContent("Nom;Valeur\nA;10\n", 'premier.csv');
    $manualId = fluxSaveFlux($userId, null, $manual, [
        'nom_fichier' => 'premier.csv',
        'donnees' => $firstFile,
    ]);
    $created[] = $manualId;
    fluxIntegrationSame(1, count(fluxListVersions($manualId, $userId)), 'Première version absente');

    $secondFile = fluxParseContent("Nom;Valeur\nB;20\n", 'second.csv');
    $second = fluxAddVersion($manualId, $userId, 'manuel', 'second.csv', $secondFile['contenu'], $secondFile);
    fluxIntegrationSame(2, $second['version'], 'Numérotation de version incorrecte');
    fluxIntegrationSame(2, count(fluxListVersions($manualId, $userId)), 'Nombre de versions incorrect');

    $manual['nom'] = 'Flux manuel modifié';
    fluxSaveFlux($userId, $manualId, $manual);
    fluxIntegrationSame('Flux manuel modifié', fluxFindFlux($manualId, $userId)['nom'], 'Modification non enregistrée');

    putenv('FLUX_CREDENTIAL_KEY=' . base64_encode(str_repeat('i', 32)));
    putenv('APP_TIMEZONE=UTC');
    $sqlInput = [
        'nom' => 'Flux SQL test',
        'type' => 'sql',
        'jdbc_url' => 'jdbc:postgresql://localhost:5432/indicator',
        'jdbc_utilisateur' => 'reader',
        'jdbc_mot_de_passe' => 'secret',
        'requete_sql' => 'SELECT date, montant FROM ventes',
        'frequence' => 'jour',
        'heure_collecte' => '02:00',
    ];
    $sql = fluxValidateFluxInput($sqlInput, null);
    $sqlId = fluxSaveFlux($userId, null, $sql);
    $created[] = $sqlId;
    $storedSql = fluxFindFlux($sqlId, $userId);
    fluxIntegrationSame(false, empty($storedSql['prochaine_collecte']), 'Échéance SQL absente');
    fluxIntegrationSame('secret', fluxDecryptSecret($storedSql['jdbc_mot_de_passe']), 'Secret non retrouvé');

    $sqlInput['jdbc_mot_de_passe'] = '';
    $updatedSql = fluxValidateFluxInput($sqlInput, $storedSql);
    fluxIntegrationSame($storedSql['jdbc_mot_de_passe'], $updatedSql['jdbc_mot_de_passe'], 'Mot de passe non conservé');
    fluxSaveFlux($userId, $sqlId, $updatedSql);
    fluxIntegrationSame('secret', fluxDecryptSecret(fluxFindFlux($sqlId, $userId)['jdbc_mot_de_passe']), 'Secret perdu après modification');

    $ownershipRefused = false;
    try {
        fluxFindFlux($manualId, $userId + 1);
    } catch (FluxNotFoundException $error) {
        $ownershipRefused = true;
    }
    fluxIntegrationSame(true, $ownershipRefused, 'Contrôle de propriété absent');

    fluxDeleteFlux($manualId, $userId);
    $created = array_values(array_diff($created, [$manualId]));
    $statement = database()->prepare('SELECT COUNT(*) FROM flux_versions WHERE idflux = :idflux');
    $statement->execute(['idflux' => $manualId]);
    fluxIntegrationSame(0, (int) $statement->fetchColumn(), 'Suppression en cascade absente');

    echo 'Test repository Flux réussi.' . PHP_EOL;
} finally {
    $statement = database()->prepare('DELETE FROM flux WHERE idutilisateur = :idutilisateur');
    $statement->execute(['idutilisateur' => $userId]);
}
