<?php
function graphStorageDir(int $userId, int $graphId): string {
    $dir = __DIR__ . "/stockage/utilisateurs/$userId/graphes/$graphId";
    if (!is_dir($dir) && !mkdir($dir, 0755, true) && !is_dir($dir)) {
        throw new RuntimeException("Impossible de créer le dossier de stockage du graphe.");
    }
    return $dir;
}

function graphStorageUrl(int $userId, int $graphId, string $file): string {
    return "stockage/utilisateurs/$userId/graphes/$graphId/" . ltrim($file, '/');
}
