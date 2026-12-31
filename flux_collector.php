<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_repository.php';
require_once __DIR__ . '/flux_validation.php';
require_once __DIR__ . '/flux_jdbc.php';

function fluxCollectSftp(array $flux): array
{
    if (!function_exists('ssh2_connect')) {
        throw new RuntimeException('L’extension PHP ssh2 est requise pour les collectes SFTP.');
    }

    $password = fluxDecryptSecret($flux['sftp_mot_de_passe'] ?? null);
    $connection = ssh2_connect((string) $flux['sftp_hote'], (int) $flux['sftp_port']);
    if (!$connection) {
        throw new RuntimeException('Connexion SFTP impossible.');
    }
    if (!ssh2_auth_password($connection, (string) $flux['sftp_utilisateur'], $password)) {
        throw new RuntimeException('Authentification SFTP refusée.');
    }
    $sftp = ssh2_sftp($connection);
    if (!$sftp) {
        throw new RuntimeException('Impossible d’ouvrir la session SFTP.');
    }

    $path = 'ssh2.sftp://' . intval($sftp) . (string) $flux['sftp_fichier'];
    $content = file_get_contents($path, false, null, 0, FLUX_MAX_FILE_SIZE + 1);
    if (!is_string($content)) {
        throw new RuntimeException('Impossible de lire le fichier sur le serveur SFTP.');
    }
    $filename = basename((string) $flux['sftp_fichier']);
    $parsed = fluxParseContent($content, $filename);

    return ['nom_fichier' => $filename, 'donnees' => $parsed];
}

function fluxCollectFlux(array $flux): array
{
    if ($flux['type'] === 'sftp') {
        return fluxCollectSftp($flux);
    }
    if ($flux['type'] === 'sql') {
        return fluxRunJdbcQuery($flux);
    }

    throw new InvalidArgumentException('Ce type de flux ne peut pas être collecté automatiquement.');
}

function fluxCollectNow(int $fluxId, int $userId): array
{
    $flux = fluxFindFlux($fluxId, $userId);
    if (!in_array($flux['type'], ['sftp', 'sql'], true)) {
        throw new InvalidArgumentException('Ce type de flux ne peut pas être collecté automatiquement.');
    }

    $secrets = [];
    $status = 'succes';
    $errorMessage = null;
    $version = null;
    try {
        if (!empty($flux['sftp_mot_de_passe'])) {
            $secrets[] = fluxDecryptSecret($flux['sftp_mot_de_passe']);
        }
        if (!empty($flux['jdbc_mot_de_passe'])) {
            $secrets[] = fluxDecryptSecret($flux['jdbc_mot_de_passe']);
        }
        $collected = fluxCollectFlux($flux);
        $version = fluxAddVersion(
            $fluxId,
            $userId,
            (string) $flux['type'],
            $collected['nom_fichier'],
            $collected['donnees']['contenu'],
            $collected['donnees']
        );
    } catch (Throwable $error) {
        $status = 'erreur';
        $errorMessage = fluxSafeError($error, $secrets);
        error_log('Collecte du flux #' . $fluxId . ' impossible : ' . $errorMessage);
    }

    $update = database()->prepare(
        'UPDATE flux SET derniere_collecte = :derniere_collecte,
         dernier_statut = :dernier_statut, derniere_erreur = :derniere_erreur
         WHERE id = :id AND idutilisateur = :idutilisateur'
    );
    $update->execute([
        'derniere_collecte' => fluxNow()->format('Y-m-d H:i:s'),
        'dernier_statut' => $status,
        'derniere_erreur' => $errorMessage,
        'id' => $fluxId,
        'idutilisateur' => $userId,
    ]);

    if ($status === 'erreur') {
        return ['success' => false, 'message' => $errorMessage];
    }

    return ['success' => true, 'id' => $version['id'], 'version' => $version['version']];
}

function fluxCollectDue(): array
{
    $now = fluxNow();
    $statement = database()->prepare(
        "SELECT * FROM flux
         WHERE actif = 1 AND type IN ('sftp', 'sql')
           AND prochaine_collecte IS NOT NULL AND prochaine_collecte <= :now
         ORDER BY prochaine_collecte, id"
    );
    $statement->execute(['now' => $now->format('Y-m-d H:i:s')]);
    $dueFlux = $statement->fetchAll();
    $results = [];

    foreach ($dueFlux as $flux) {
        $secrets = [];
        $status = 'succes';
        $errorMessage = null;
        $version = null;
        try {
            if (!empty($flux['sftp_mot_de_passe'])) {
                $secrets[] = fluxDecryptSecret($flux['sftp_mot_de_passe']);
            }
            if (!empty($flux['jdbc_mot_de_passe'])) {
                $secrets[] = fluxDecryptSecret($flux['jdbc_mot_de_passe']);
            }
            $collected = fluxCollectFlux($flux);
            $version = fluxAddVersion(
                (int) $flux['id'],
                (int) $flux['idutilisateur'],
                (string) $flux['type'],
                $collected['nom_fichier'],
                $collected['donnees']['contenu'],
                $collected['donnees']
            );
        } catch (Throwable $error) {
            $status = 'erreur';
            $errorMessage = fluxSafeError($error, $secrets);
            error_log('Collecte planifiée du flux #' . $flux['id'] . ' impossible : ' . $errorMessage);
        }

        try {
            $next = fluxNextCollection($flux, $now);
            $nextValue = $next?->format('Y-m-d H:i:s');
        } catch (Throwable $error) {
            $nextValue = null;
            $status = 'erreur';
            $errorMessage = fluxSafeError($error, $secrets);
            error_log('Collecte planifiée du flux #' . $flux['id'] . ' impossible : ' . $errorMessage);
        }

        $update = database()->prepare(
            'UPDATE flux SET derniere_collecte = :derniere_collecte,
             dernier_statut = :dernier_statut, derniere_erreur = :derniere_erreur,
             prochaine_collecte = :prochaine_collecte
             WHERE id = :id'
        );
        $update->execute([
            'derniere_collecte' => $now->format('Y-m-d H:i:s'),
            'dernier_statut' => $status,
            'derniere_erreur' => $errorMessage,
            'prochaine_collecte' => $nextValue,
            'id' => (int) $flux['id'],
        ]);
        $results[] = [
            'id' => (int) $flux['id'],
            'nom' => $flux['nom'],
            'statut' => $status,
            'version' => $version['version'] ?? null,
            'erreur' => $errorMessage,
        ];
    }

    return $results;
}
