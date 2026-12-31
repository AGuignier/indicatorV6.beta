<?php
declare(strict_types=1);

require_once __DIR__ . '/../flux_data.php';
require_once __DIR__ . '/../flux_schedule.php';
require_once __DIR__ . '/../flux_validation.php';

$tests = [];

function fluxTestCase(string $name, callable $test): void
{
    global $tests;
    $tests[] = [$name, $test];
}

function fluxTestSame($expected, $actual): void
{
    if ($expected !== $actual) {
        throw new RuntimeException('Valeur attendue : ' . var_export($expected, true) . ' ; valeur reçue : ' . var_export($actual, true));
    }
}

function fluxTestTrue(bool $condition, string $message = 'Condition fausse.'): void
{
    if (!$condition) {
        throw new RuntimeException($message);
    }
}

function fluxTestThrows(callable $callback, string $class = InvalidArgumentException::class): void
{
    try {
        $callback();
    } catch (Throwable $error) {
        if ($error instanceof $class) {
            return;
        }
        throw new RuntimeException('Exception inattendue : ' . $error::class . ' - ' . $error->getMessage());
    }
    throw new RuntimeException('Exception attendue : ' . $class);
}

putenv('APP_TIMEZONE=UTC');
putenv('FLUX_CREDENTIAL_KEY=' . base64_encode(str_repeat('k', 32)));

fluxTestCase('Import CSV avec délimiteur et colonnes dupliquées', static function (): void {
    $parsed = fluxParseContent("Nom;Valeur;Valeur\nCafé;12;13\n", 'ventes.csv');
    fluxTestSame(['Nom', 'Valeur', 'Valeur_2'], $parsed['colonnes']);
    fluxTestSame('Café', $parsed['lignes'][0]['Nom']);
    fluxTestSame('13', $parsed['lignes'][0]['Valeur_2']);
    fluxTestSame('csv', $parsed['format']);
});

fluxTestCase('Import JSON avec union des colonnes', static function (): void {
    $parsed = fluxParseContent('[{"Date":"2026-01-01","Montant":12.5},{"Date":"2026-01-02","Montant":null,"Extra":true}]', 'ventes.json');
    fluxTestSame(['Date', 'Montant', 'Extra'], $parsed['colonnes']);
    fluxTestSame(12.5, $parsed['lignes'][0]['Montant']);
    fluxTestSame(null, $parsed['lignes'][0]['Extra']);
    fluxTestSame(true, $parsed['lignes'][1]['Extra']);
});

fluxTestCase('Table JSON associative conservant le mapping des colonnes', static function (): void {
    $parsed = fluxNormalizeTable(['Nom', 'Valeur'], [['Valeur' => 2, 'Nom' => 'A']]);
    fluxTestSame(['Nom' => 'A', 'Valeur' => 2], $parsed['lignes'][0]);
});

fluxTestCase('Conversion des versions en TSV', static function (): void {
    $tsv = fluxRowsToTsv(['nom', 'valeur', 'actif', 'vide'], [
        ['nom' => 'Café', 'valeur' => "A\tB", 'actif' => true, 'vide' => null],
        ['nom' => 'Ligne "2"', 'valeur' => 12.5, 'actif' => false, 'vide' => 'X'],
    ]);
    $lines = explode("\n", trim($tsv));
    fluxTestSame("nom\tvaleur\tactif\tvide", $lines[0]);
    $first = str_getcsv($lines[1], "\t", '"', '\\');
    fluxTestSame('Café', $first[0]);
    fluxTestSame("A\tB", $first[1]);
    fluxTestSame('true', $first[2]);
    fluxTestSame('', $first[3]);
    $second = str_getcsv($lines[2], "\t", '"', '\\');
    fluxTestSame('Ligne "2"', $second[0]);
    fluxTestSame('12.5', $second[1]);
    fluxTestSame('false', $second[2]);
});

fluxTestCase('Format de fichier refusé', static function (): void {
    fluxTestThrows(static fn() => fluxParseContent('col1,col2\n1,2', 'ventes.xlsx'));
});

fluxTestCase('Requête SQL en lecture seule', static function (): void {
    fluxTestSame('SELECT * FROM ventes', fluxValidateSelectQuery(' SELECT * FROM ventes; '));
    fluxTestThrows(static fn() => fluxValidateSelectQuery('DELETE FROM ventes'));
    fluxTestThrows(static fn() => fluxValidateSelectQuery('SELECT 1; SELECT 2'));
    fluxTestThrows(static fn() => fluxValidateSelectQuery('SELECT * FROM ventes -- commentaire'));
});

fluxTestCase('Validation des planifications', static function (): void {
    $daily = fluxValidateSchedule(['frequence' => 'jour', 'heure_collecte' => '06:30']);
    fluxTestSame('06:30:00', $daily['heure_collecte']);
    fluxTestThrows(static fn() => fluxValidateSchedule(['frequence' => 'semaine', 'heure_collecte' => '06:30']));
    fluxTestThrows(static fn() => fluxValidateSchedule([
        'frequence' => 'annee', 'heure_collecte' => '06:30', 'jour_mois' => 1,
    ]));
});

fluxTestCase('Prochaine collecte quotidienne', static function (): void {
    $flux = ['type' => 'sql', 'frequence' => 'jour', 'heure_collecte' => '02:00:00'];
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-01 10:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-01-02 02:00:00', $next->format('Y-m-d H:i:s'));
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-01 01:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-01-01 02:00:00', $next->format('Y-m-d H:i:s'));
});

fluxTestCase('Prochaine collecte hebdomadaire', static function (): void {
    $flux = ['type' => 'sftp', 'frequence' => 'semaine', 'heure_collecte' => '02:00:00', 'jour_semaine' => 5];
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-05 10:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-01-09 02:00:00', $next->format('Y-m-d H:i:s'));
    $flux['jour_semaine'] = 1;
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-05 10:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-01-12 02:00:00', $next->format('Y-m-d H:i:s'));
});

fluxTestCase('Collecte bimestrielle et jours absents ignorés', static function (): void {
    $flux = [
        'type' => 'sql', 'frequence' => '2_mois', 'heure_collecte' => '02:00:00',
        'jour_mois' => 31, 'mois_reference' => 1,
    ];
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-15 10:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-01-31 02:00:00', $next->format('Y-m-d H:i:s'));
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-01-31 03:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-03-31 02:00:00', $next->format('Y-m-d H:i:s'));
    $flux['frequence'] = 'mois';
    $next = fluxNextCollection($flux, new DateTimeImmutable('2026-03-31 03:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2026-05-31 02:00:00', $next->format('Y-m-d H:i:s'));
});

fluxTestCase('Collecte annuelle le 29 février', static function (): void {
    $flux = [
        'type' => 'sql', 'frequence' => 'annee', 'heure_collecte' => '02:00:00',
        'jour_mois' => 29, 'mois_reference' => 2,
    ];
    $next = fluxNextCollection($flux, new DateTimeImmutable('2025-03-01 00:00:00', new DateTimeZone('UTC')));
    fluxTestSame('2028-02-29 02:00:00', $next->format('Y-m-d H:i:s'));
});

fluxTestCase('Flux manuel sans échéance', static function (): void {
    $next = fluxNextCollection(['type' => 'manuel'], new DateTimeImmutable('2026-01-01', new DateTimeZone('UTC')));
    fluxTestSame(null, $next);
});

fluxTestCase('Validation SQL et chiffrement du mot de passe', static function (): void {
    $data = fluxValidateFluxInput([
        'nom' => 'Ventes JDBC',
        'type' => 'sql',
        'jdbc_url' => 'jdbc:postgresql://localhost:5432/indicator',
        'jdbc_utilisateur' => 'reader',
        'jdbc_mot_de_passe' => 'secret',
        'requete_sql' => 'SELECT date, montant FROM ventes',
        'frequence' => 'semaine',
        'heure_collecte' => '06:30',
        'jour_semaine' => 2,
    ], null);
    fluxTestTrue($data['jdbc_mot_de_passe'] !== 'secret');
    fluxTestSame('secret', fluxDecryptSecret($data['jdbc_mot_de_passe']));
    fluxTestSame('postgresql', $data['jdbc_driver']);
    fluxTestSame(2, $data['jour_semaine']);
    fluxTestSame(null, $data['jour_mois']);
});

fluxTestCase('Drivers JDBC intégrés et détection', static function (): void {
    foreach (fluxJdbcDriverDefinitions() as $key => $definition) {
        if ($definition['jar'] !== null) {
            fluxTestTrue(is_file(__DIR__ . '/../drivers/' . $definition['jar']), 'Driver absent : ' . $key);
        }
    }
    fluxTestSame('mysql', fluxResolveJdbcDriverKey('auto', 'jdbc:mysql://localhost/indicator'));
    fluxTestSame('sqlite', fluxResolveJdbcDriverKey('auto', 'jdbc:sqlite:/tmp/indicator.db'));
    fluxTestSame('custom', fluxResolveJdbcDriverKey('auto', 'jdbc:oracle:thin:@localhost:1521/indicator'));
    fluxTestThrows(static fn() => fluxResolveJdbcDriverKey('mysql', 'jdbc:postgresql://localhost/indicator'));

    $classpath = fluxJdbcClasspath(['jdbc_driver' => 'mysql', 'jdbc_url' => 'jdbc:mysql://localhost/indicator']);
    fluxTestTrue(str_ends_with($classpath, 'mysql-connector-j-8.4.0.jar'));
    putenv('FLUX_JDBC_CLASSPATH=/tmp/custom.jar');
    $classpath = fluxJdbcClasspath(['jdbc_driver' => 'mysql', 'jdbc_url' => 'jdbc:mysql://localhost/indicator']);
    fluxTestTrue(str_starts_with($classpath, '/tmp/custom.jar' . PATH_SEPARATOR));
    putenv('FLUX_JDBC_CLASSPATH');
    fluxTestThrows(static fn() => fluxJdbcClasspath(['jdbc_driver' => 'custom', 'jdbc_url' => 'jdbc:oracle:thin:@localhost']), RuntimeException::class);
});

fluxTestCase('SQLite sans utilisateur', static function (): void {
    $data = fluxValidateFluxInput([
        'nom' => 'Flux SQLite',
        'type' => 'sql',
        'jdbc_driver' => 'sqlite',
        'jdbc_url' => 'jdbc:sqlite:/tmp/indicator.db',
        'jdbc_utilisateur' => '',
        'jdbc_mot_de_passe' => '',
        'requete_sql' => 'SELECT 1',
        'frequence' => 'jour',
        'heure_collecte' => '02:00',
    ], null);
    fluxTestSame('sqlite', $data['jdbc_driver']);
    fluxTestSame('', $data['jdbc_utilisateur']);
});

fluxTestCase('Confirmation obligatoire du changement de type', static function (): void {
    $existing = ['type' => 'sql', 'jdbc_mot_de_passe' => null];
    $input = ['nom' => 'Flux', 'type' => 'manuel'];
    fluxTestThrows(static fn() => fluxValidateFluxInput($input, $existing));
    $input['type_change_confirme'] = '1';
    $data = fluxValidateFluxInput($input, $existing);
    fluxTestSame('manuel', $data['type']);
    fluxTestSame('auto', $data['jdbc_driver']);
    fluxTestSame(null, $data['frequence']);
});

fluxTestCase('Chiffrement authentifié et masquage des erreurs', static function (): void {
    $encrypted = fluxEncryptSecret('mot-de-passe');
    fluxTestSame('mot-de-passe', fluxDecryptSecret($encrypted));
    $payload = base64_decode($encrypted, true);
    $payload[strlen($payload) - 1] = $payload[strlen($payload) - 1] ^ "\1";
    $tampered = base64_encode($payload);
    fluxTestThrows(static fn() => fluxDecryptSecret($tampered), RuntimeException::class);
    $error = new RuntimeException('Échec pour mot-de-passe');
    fluxTestSame('Échec pour ***', fluxSafeError($error, ['mot-de-passe']));
});

$failures = 0;
foreach ($tests as [$name, $test]) {
    try {
        $test();
        echo '[OK] ' . $name . PHP_EOL;
    } catch (Throwable $error) {
        $failures++;
        fwrite(STDERR, '[ÉCHEC] ' . $name . ' : ' . $error->getMessage() . PHP_EOL);
    }
}

echo count($tests) - $failures . '/' . count($tests) . ' tests réussis.' . PHP_EOL;
exit($failures === 0 ? 0 : 1);
