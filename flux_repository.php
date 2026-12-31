<?php
declare(strict_types=1);

require_once __DIR__ . '/flux_bootstrap.php';
require_once __DIR__ . '/flux_data.php';
require_once __DIR__ . '/flux_schedule.php';
require_once __DIR__ . '/flux_validation.php';

function fluxInsertVersion(
    PDO $pdo,
    int $fluxId,
    string $source,
    string $filename,
    string $content,
    array $parsed
): array {
    $statement = $pdo->prepare('SELECT COALESCE(MAX(version), 0) + 1 FROM flux_versions WHERE idflux = :idflux');
    $statement->execute(['idflux' => $fluxId]);
    $version = (int) $statement->fetchColumn();
    $filename = basename(trim($filename));
    if ($filename === '') {
        $filename = 'jeu-de-donnees.' . ($parsed['format'] ?? 'json');
    }
    if (fluxStringLength($filename) > 255) {
        $filename = function_exists('mb_substr') ? mb_substr($filename, 0, 255) : substr($filename, 0, 255);
    }

    $statement = $pdo->prepare(
        'INSERT INTO flux_versions
         (idflux, version, nom_fichier, type_contenu, contenu, colonnes, donnees, nombre_lignes, source)
         VALUES
         (:idflux, :version, :nom_fichier, :type_contenu, :contenu, :colonnes, :donnees, :nombre_lignes, :source)'
    );
    $statement->execute([
        'idflux' => $fluxId,
        'version' => $version,
        'nom_fichier' => $filename,
        'type_contenu' => (string) ($parsed['format'] ?? 'json'),
        'contenu' => $content,
        'colonnes' => fluxJsonEncode(array_values($parsed['colonnes'])),
        'donnees' => fluxJsonEncode(array_values($parsed['lignes'])),
        'nombre_lignes' => count($parsed['lignes']),
        'source' => $source,
    ]);

    return ['id' => (int) $pdo->lastInsertId(), 'version' => $version];
}

function fluxLockFlux(PDO $pdo, int $fluxId, int $userId): array
{
    $statement = $pdo->prepare('SELECT * FROM flux WHERE id = :id AND idutilisateur = :idutilisateur FOR UPDATE');
    $statement->execute(['id' => $fluxId, 'idutilisateur' => $userId]);
    $flux = $statement->fetch();
    if (!$flux) {
        throw new FluxNotFoundException('Flux introuvable.');
    }

    return $flux;
}

function fluxAddVersion(
    int $fluxId,
    int $userId,
    string $source,
    string $filename,
    string $content,
    array $parsed
): array {
    if (!in_array($source, ['manuel', 'sftp', 'sql'], true)) {
        throw new InvalidArgumentException('La source de la version est invalide.');
    }

    $pdo = database();
    try {
        $pdo->beginTransaction();
        $flux = fluxLockFlux($pdo, $fluxId, $userId);
        if ($source === 'manuel' && $flux['type'] !== 'manuel') {
            throw new InvalidArgumentException('Seul un flux manuel peut recevoir une version ajoutée manuellement.');
        }
        if ($source !== 'manuel' && $flux['type'] !== $source) {
            throw new InvalidArgumentException('Le type du flux ne correspond pas à cette collecte.');
        }
        $result = fluxInsertVersion($pdo, $fluxId, $source, $filename, $content, $parsed);
        $pdo->commit();

        return $result;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function fluxSaveFlux(int $userId, ?int $id, array $data, ?array $initialVersion = null): int
{
    $pdo = database();
    $nextCollection = fluxNextCollection($data, fluxNow());
    $nextCollectionValue = $nextCollection?->format('Y-m-d H:i:s');

    try {
        $pdo->beginTransaction();
        if ($id !== null) {
            fluxLockFlux($pdo, $id, $userId);
            $assignments = [];
            foreach (array_keys($data) as $field) {
                $assignments[] = "`{$field}` = :{$field}";
            }
            $data['prochaine_collecte'] = $nextCollectionValue;
            $data['id'] = $id;
            $data['idutilisateur'] = $userId;
            $statement = $pdo->prepare(
                'UPDATE flux SET ' . implode(', ', $assignments) . ',
                 `prochaine_collecte` = :prochaine_collecte,
                 `dernier_statut` = NULL,
                 `derniere_erreur` = NULL
                 WHERE `id` = :id AND `idutilisateur` = :idutilisateur'
            );
            $statement->execute($data);
            $fluxId = $id;
        } else {
            $data['idutilisateur'] = $userId;
            $data['prochaine_collecte'] = $nextCollectionValue;
            $fields = array_keys($data);
            $columns = implode(', ', array_map(static fn(string $field): string => "`{$field}`", $fields));
            $placeholders = implode(', ', array_map(static fn(string $field): string => ":{$field}", $fields));
            $statement = $pdo->prepare("INSERT INTO flux ({$columns}) VALUES ({$placeholders})");
            $statement->execute($data);
            $fluxId = (int) $pdo->lastInsertId();
        }

        if ($initialVersion !== null) {
            fluxInsertVersion(
                $pdo,
                $fluxId,
                'manuel',
                $initialVersion['nom_fichier'],
                $initialVersion['donnees']['contenu'],
                $initialVersion['donnees']
            );
        }

        $pdo->commit();
        return $fluxId;
    } catch (Throwable $error) {
        if ($pdo->inTransaction()) {
            $pdo->rollBack();
        }
        throw $error;
    }
}

function fluxDeleteFlux(int $id, int $userId): void
{
    $statement = database()->prepare('DELETE FROM flux WHERE id = :id AND idutilisateur = :idutilisateur');
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    if ($statement->rowCount() !== 1) {
        throw new FluxNotFoundException('Flux introuvable.');
    }
}

function fluxListVersions(int $fluxId, int $userId): array
{
    fluxFindFlux($fluxId, $userId);
    $statement = database()->prepare(
        'SELECT id, idflux, version, nom_fichier, type_contenu, nombre_lignes, source, date_creation
         FROM flux_versions
         WHERE idflux = :idflux
         ORDER BY version DESC'
    );
    $statement->execute(['idflux' => $fluxId]);

    return $statement->fetchAll();
}
