<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_credentials.php';
require_once __DIR__ . '/flux_drivers.php';

function fluxStringLength(string $value): int
{
    return function_exists('mb_strlen') ? mb_strlen($value) : strlen($value);
}

function fluxRequiredText(array $input, string $field, string $label, int $maxLength): string
{
    $value = trim((string) ($input[$field] ?? ''));
    if ($value === '') {
        throw new InvalidArgumentException($label . ' est requis.');
    }
    if (fluxStringLength($value) > $maxLength) {
        throw new InvalidArgumentException($label . ' ne peut pas dépasser ' . $maxLength . ' caractères.');
    }

    return $value;
}

function fluxValidateSelectQuery(string $query): string
{
    $query = trim($query);
    $query = preg_replace('/;+\s*$/', '', $query);
    $query = trim((string) $query);
    if ($query === '') {
        throw new InvalidArgumentException('La requête SQL est requise.');
    }
    if (fluxStringLength($query) > 100000) {
        throw new InvalidArgumentException('La requête SQL ne peut pas dépasser 100 000 caractères.');
    }
    if (strpos($query, ';') !== false) {
        throw new InvalidArgumentException('Une seule instruction SQL est autorisée.');
    }
    if (!preg_match('/^(SELECT|WITH)\b/i', $query)) {
        throw new InvalidArgumentException('Seule une requête SELECT ou WITH est autorisée.');
    }
    if (preg_match('/\b(INSERT|UPDATE|DELETE|DROP|ALTER|CREATE|ATTACH|DETACH|PRAGMA|VACUUM|REINDEX|REPLACE|TRUNCATE|GRANT|LOAD_EXTENSION|MERGE|CALL|EXEC|EXECUTE)\b/i', $query)) {
        throw new InvalidArgumentException('La requête SQL contient une instruction interdite.');
    }
    if (strpos($query, '--') !== false || strpos($query, '/*') !== false) {
        throw new InvalidArgumentException('Les commentaires SQL ne sont pas acceptés.');
    }

    return $query;
}

function fluxValidateSchedule(array $input): array
{
    $frequency = (string) ($input['frequence'] ?? '');
    $frequencies = ['jour', 'semaine', 'mois', '2_mois', '3_mois', '4_mois', '6_mois', 'annee'];
    if (!in_array($frequency, $frequencies, true)) {
        throw new InvalidArgumentException('La fréquence de collecte est invalide.');
    }

    $time = trim((string) ($input['heure_collecte'] ?? ''));
    if (!preg_match('/^([01]\d|2[0-3]):[0-5]\d(?::[0-5]\d)?$/', $time)) {
        throw new InvalidArgumentException('L’heure de collecte est invalide.');
    }
    if (strlen($time) === 5) {
        $time .= ':00';
    }

    $schedule = [
        'frequence' => $frequency,
        'heure_collecte' => $time,
        'jour_semaine' => null,
        'jour_mois' => null,
        'mois_reference' => null,
    ];

    if ($frequency === 'semaine') {
        $day = filter_var($input['jour_semaine'] ?? null, FILTER_VALIDATE_INT);
        if ($day === false || $day < 1 || $day > 7) {
            throw new InvalidArgumentException('Choisissez le jour de collecte dans la semaine.');
        }
        $schedule['jour_semaine'] = $day;
    }

    $monthly = ['mois', '2_mois', '3_mois', '4_mois', '6_mois', 'annee'];
    if (in_array($frequency, $monthly, true)) {
        $day = filter_var($input['jour_mois'] ?? null, FILTER_VALIDATE_INT);
        if ($day === false || $day < 1 || $day > 31) {
            throw new InvalidArgumentException('Choisissez un jour de collecte entre 1 et 31.');
        }
        $schedule['jour_mois'] = $day;
    }

    if ($frequency !== 'jour' && $frequency !== 'semaine' && $frequency !== 'mois') {
        $month = filter_var($input['mois_reference'] ?? null, FILTER_VALIDATE_INT);
        if ($month === false || $month < 1 || $month > 12) {
            throw new InvalidArgumentException('Choisissez le mois de référence de la collecte.');
        }
        $schedule['mois_reference'] = $month;
    }

    return $schedule;
}

function fluxValidateFluxInput(array $input, ?array $existing): array
{
    $name = fluxRequiredText($input, 'nom', 'Le nom du flux', 255);
    $type = (string) ($input['type'] ?? '');
    if (!in_array($type, ['manuel', 'sftp', 'sql'], true)) {
        throw new InvalidArgumentException('Le type de flux est invalide.');
    }

    $sameType = $existing !== null && (string) $existing['type'] === $type;
    if ($existing !== null && !$sameType && (string) ($input['type_change_confirme'] ?? '') !== '1') {
        throw new InvalidArgumentException('Confirmez le changement de type avant d’enregistrer.');
    }

    $fields = [
        'sftp_hote', 'sftp_port', 'sftp_utilisateur', 'sftp_mot_de_passe', 'sftp_fichier',
        'jdbc_url', 'jdbc_driver', 'jdbc_utilisateur', 'jdbc_mot_de_passe', 'requete_sql',
        'frequence', 'heure_collecte', 'jour_semaine', 'jour_mois', 'mois_reference',
    ];
    $data = array_fill_keys($fields, null);
    $data['nom'] = $name;
    $data['type'] = $type;
    $data['jdbc_driver'] = 'auto';

    if ($type === 'manuel') {
        return $data;
    }

    if ($type === 'sftp') {
        $host = fluxRequiredText($input, 'sftp_hote', 'Le serveur SFTP', 255);
        if (preg_match('/[\s\/@]/', $host)) {
            throw new InvalidArgumentException('Le serveur SFTP doit être un nom d’hôte ou une adresse IP sans protocole.');
        }
        $port = filter_var($input['sftp_port'] ?? 22, FILTER_VALIDATE_INT);
        if ($port === false || $port < 1 || $port > 65535) {
            throw new InvalidArgumentException('Le port SFTP est invalide.');
        }
        $remoteFile = fluxRequiredText($input, 'sftp_fichier', 'Le fichier SFTP', 1000);
        if (!str_starts_with($remoteFile, '/') || strpos($remoteFile, "\0") !== false) {
            throw new InvalidArgumentException('Le fichier SFTP doit être un chemin absolu, par exemple /donnees/ventes.csv.');
        }
        $password = (string) ($input['sftp_mot_de_passe'] ?? '');
        if ($password !== '') {
            $encryptedPassword = fluxEncryptSecret($password);
        } elseif ($sameType) {
            $encryptedPassword = (string) ($existing['sftp_mot_de_passe'] ?? '');
        } else {
            $encryptedPassword = '';
        }
        if ($encryptedPassword === '') {
            throw new InvalidArgumentException('Le mot de passe SFTP est requis.');
        }

        $data['sftp_hote'] = $host;
        $data['sftp_port'] = $port;
        $data['sftp_utilisateur'] = fluxRequiredText($input, 'sftp_utilisateur', 'L’utilisateur SFTP', 255);
        $data['sftp_mot_de_passe'] = $encryptedPassword;
        $data['sftp_fichier'] = $remoteFile;
    }

    if ($type === 'sql') {
        $jdbcUrl = fluxRequiredText($input, 'jdbc_url', 'L’URL JDBC', 1000);
        if (!str_starts_with($jdbcUrl, 'jdbc:') || preg_match('/[?&](?:password|pwd)=/i', $jdbcUrl)) {
            throw new InvalidArgumentException('Saisissez une URL JDBC valide sans mot de passe dans l’URL.');
        }
        $password = (string) ($input['jdbc_mot_de_passe'] ?? '');
        if ($password !== '') {
            $encryptedPassword = fluxEncryptSecret($password);
        } elseif ($sameType) {
            $encryptedPassword = (string) ($existing['jdbc_mot_de_passe'] ?? '');
        } else {
            $encryptedPassword = '';
        }

        $selectedDriver = (string) ($input['jdbc_driver'] ?? ($existing['jdbc_driver'] ?? 'auto'));
        $data['jdbc_url'] = $jdbcUrl;
        $data['jdbc_driver'] = fluxResolveJdbcDriverKey($selectedDriver, $jdbcUrl);
        $data['jdbc_utilisateur'] = $data['jdbc_driver'] === 'sqlite'
            ? trim((string) ($input['jdbc_utilisateur'] ?? ''))
            : fluxRequiredText($input, 'jdbc_utilisateur', 'L’utilisateur JDBC', 255);
        $data['jdbc_mot_de_passe'] = $encryptedPassword !== '' ? $encryptedPassword : null;
        $data['requete_sql'] = fluxValidateSelectQuery((string) ($input['requete_sql'] ?? ''));
    }

    return array_merge($data, fluxValidateSchedule($input));
}
