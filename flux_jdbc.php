<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_data.php';
require_once __DIR__ . '/flux_credentials.php';
require_once __DIR__ . '/flux_schedule.php';
require_once __DIR__ . '/flux_drivers.php';

function fluxRunJdbcQuery(array $flux): array
{
    $driver = fluxJdbcDriver($flux);
    $classpath = fluxJdbcClasspath($flux);
    $javaBin = getenv('FLUX_JAVA_BIN') ?: 'java';
    $source = __DIR__ . '/lib/FluxJdbcCollector.java';
    $command = [$javaBin, '-cp', $classpath, $source];
    $environment = array_merge(getenv(), [
        'FLUX_JDBC_DRIVER' => $driver['key'],
        'FLUX_JDBC_URL' => (string) $flux['jdbc_url'],
        'FLUX_JDBC_USER' => (string) $flux['jdbc_utilisateur'],
        'FLUX_JDBC_PASSWORD' => fluxDecryptSecret($flux['jdbc_mot_de_passe'] ?? null),
    ]);
    $descriptors = [0 => ['pipe', 'r'], 1 => ['pipe', 'w'], 2 => ['pipe', 'w']];
    $process = proc_open($command, $descriptors, $pipes, __DIR__, $environment);
    if (!is_resource($process)) {
        throw new RuntimeException('Impossible de démarrer le collecteur JDBC Java.');
    }

    $stdout = '';
    $stderr = '';
    $timeout = max(5, (int) (getenv('FLUX_JDBC_TIMEOUT') ?: 60));
    try {
        fwrite($pipes[0], (string) $flux['requete_sql']);
        fclose($pipes[0]);
        stream_set_blocking($pipes[1], false);
        stream_set_blocking($pipes[2], false);
        $started = microtime(true);

        while (true) {
            $stdout .= stream_get_contents($pipes[1]);
            $stderr .= stream_get_contents($pipes[2]);
            $status = proc_get_status($process);
            if (!$status['running']) {
                break;
            }
            if (microtime(true) - $started >= $timeout) {
                proc_terminate($process);
                throw new RuntimeException('La requête JDBC a dépassé le délai autorisé.');
            }
            if (strlen($stdout) > 25000000 || strlen($stderr) > 1000000) {
                proc_terminate($process);
                throw new RuntimeException('La réponse JDBC est trop volumineuse.');
            }
            usleep(50000);
        }

        $stdout .= stream_get_contents($pipes[1]);
        $stderr .= stream_get_contents($pipes[2]);
        $exitCode = (int) $status['exitcode'];
        fclose($pipes[1]);
        fclose($pipes[2]);
        $closeCode = proc_close($process);
        if ($exitCode < 0) {
            $exitCode = $closeCode;
        }
    } catch (Throwable $error) {
        foreach ($pipes as $pipe) {
            if (is_resource($pipe)) {
                fclose($pipe);
            }
        }
        proc_close($process);
        throw $error;
    }

    if ($exitCode !== 0) {
        $message = trim($stderr) !== '' ? trim($stderr) : 'Code de sortie ' . $exitCode . '.';
        throw new RuntimeException('Collecte JDBC impossible : ' . $message);
    }

    $decoded = json_decode($stdout, true);
    if (!is_array($decoded) || !isset($decoded['colonnes'], $decoded['lignes'])
        || !is_array($decoded['colonnes']) || !is_array($decoded['lignes'])) {
        $message = 'La réponse du collecteur JDBC est invalide : ' . json_last_error_msg() . '.';
        error_log($message);
        throw new RuntimeException($message);
    }
    $parsed = fluxNormalizeTable($decoded['colonnes'], $decoded['lignes']);
    $parsed['format'] = 'json';
    $parsed['contenu'] = fluxJsonEncode(['colonnes' => $parsed['colonnes'], 'lignes' => $parsed['lignes']]);

    return [
        'nom_fichier' => 'flux-' . (int) $flux['id'] . '-' . fluxNow()->format('Ymd-His') . '.json',
        'donnees' => $parsed,
    ];
}
