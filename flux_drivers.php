<?php
declare(strict_types=1);

function fluxJdbcDriverDefinitions(): array
{
    return [
        'mysql' => [
            'label' => 'MySQL 8.x (intégré)',
            'prefix' => 'jdbc:mysql:',
            'placeholder' => 'jdbc:mysql://localhost:3306/indicator',
            'jar' => 'mysql-connector-j-8.4.0.jar',
        ],
        'mariadb' => [
            'label' => 'MariaDB / XAMPP (intégré)',
            'prefix' => 'jdbc:mariadb:',
            'placeholder' => 'jdbc:mariadb://localhost:3306/indicator',
            'jar' => 'mariadb-java-client-3.4.1.jar',
        ],
        'postgresql' => [
            'label' => 'PostgreSQL (intégré)',
            'prefix' => 'jdbc:postgresql:',
            'placeholder' => 'jdbc:postgresql://localhost:5432/indicator',
            'jar' => 'postgresql-42.7.4.jar',
        ],
        'sqlserver' => [
            'label' => 'SQL Server (intégré)',
            'prefix' => 'jdbc:sqlserver://',
            'placeholder' => 'jdbc:sqlserver://localhost:1433;databaseName=indicator;encrypt=true',
            'jar' => 'mssql-jdbc-12.8.1.jre11.jar',
        ],
        'sqlite' => [
            'label' => 'SQLite (intégré)',
            'prefix' => 'jdbc:sqlite:',
            'placeholder' => 'jdbc:sqlite:/chemin/vers/indicator.db',
            'jar' => 'sqlite-jdbc-3.46.1.3.jar',
        ],
        'auto' => [
            'label' => 'Détection depuis l’URL',
            'prefix' => '',
            'placeholder' => 'jdbc:...',
            'jar' => null,
        ],
        'custom' => [
            'label' => 'Driver personnalisé (FLUX_JDBC_CLASSPATH)',
            'prefix' => '',
            'placeholder' => 'jdbc:...',
            'jar' => null,
        ],
    ];
}

function fluxResolveJdbcDriverKey(string $selected, string $jdbcUrl): string
{
    $selected = strtolower(trim($selected));
    if ($selected === '') {
        $selected = 'auto';
    }
    $definitions = fluxJdbcDriverDefinitions();
    if (!isset($definitions[$selected])) {
        throw new InvalidArgumentException('Le driver JDBC sélectionné est invalide.');
    }

    if ($selected === 'auto') {
        foreach ($definitions as $key => $definition) {
            if (in_array($key, ['auto', 'custom'], true) || $definition['prefix'] === '') {
                continue;
            }
            if (str_starts_with($jdbcUrl, $definition['prefix'])) {
                return $key;
            }
        }
        return 'custom';
    }

    if ($selected === 'custom') {
        return 'custom';
    }

    $definition = $definitions[$selected];
    if (!str_starts_with($jdbcUrl, $definition['prefix'])) {
        throw new InvalidArgumentException(
            'L’URL JDBC ne correspond pas au driver ' . $definition['label'] . '. Préfixe attendu : ' . $definition['prefix']
        );
    }

    return $selected;
}

function fluxJdbcDriver(array $flux): array
{
    $key = fluxResolveJdbcDriverKey(
        (string) ($flux['jdbc_driver'] ?? 'auto'),
        (string) ($flux['jdbc_url'] ?? '')
    );
    $definition = fluxJdbcDriverDefinitions()[$key];
    $definition['key'] = $key;
    $definition['jarPath'] = null;

    if ($definition['jar'] !== null) {
        $path = __DIR__ . '/drivers/' . $definition['jar'];
        if (!is_file($path)) {
            throw new RuntimeException('Le driver JDBC ' . $definition['label'] . ' est absent du dossier drivers.');
        }
        $definition['jarPath'] = $path;
    }

    return $definition;
}

function fluxJdbcClasspath(array $flux): string
{
    $driver = fluxJdbcDriver($flux);
    $custom = trim((string) getenv('FLUX_JDBC_CLASSPATH'));
    if ($driver['key'] === 'custom') {
        if ($custom === '') {
            throw new RuntimeException('FLUX_JDBC_CLASSPATH doit indiquer le driver JDBC personnalisé.');
        }
        return $custom;
    }

    return $custom !== '' ? $custom . PATH_SEPARATOR . $driver['jarPath'] : $driver['jarPath'];
}
