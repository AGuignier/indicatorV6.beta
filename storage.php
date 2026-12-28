<?php
function graphStorageDir(int $clientId, int $userId, int $graphId): string {
    $dir = __DIR__ . "/stockage/clients/$clientId/utilisateurs/$userId/graphes/$graphId";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException("Impossible de créer le dossier de stockage du graphe.");
    }
    return $dir;
}
