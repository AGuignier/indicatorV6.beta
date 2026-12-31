<?php
declare(strict_types=1);

require_once __DIR__ . '/database.php';

if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'httponly' => true,
        'samesite' => 'Lax',
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
    ]);
    session_start();
}

final class FluxNotFoundException extends RuntimeException
{
}

function fluxCurrentUserId(): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function fluxJsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function fluxRequirePageUser(): int
{
    $userId = fluxCurrentUserId();
    if ($userId <= 0) {
        header('Location: login.php');
        exit();
    }

    return $userId;
}

function fluxRequireApiUser(): int
{
    $userId = fluxCurrentUserId();
    if ($userId <= 0) {
        fluxJsonResponse(['success' => false, 'message' => 'Authentification requise.'], 401);
    }

    return $userId;
}

function fluxCsrfToken(): string
{
    if (empty($_SESSION['flux_csrf'])) {
        $_SESSION['flux_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['flux_csrf'];
}

function fluxVerifyCsrf(): void
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';
    if (!is_string($token) || !hash_equals(fluxCsrfToken(), $token)) {
        fluxJsonResponse(['success' => false, 'message' => 'Jeton CSRF invalide.'], 403);
    }
}

function fluxSetFlash(string $type, string $message): void
{
    $_SESSION['flux_flash'] = ['type' => $type, 'message' => $message];
}

function fluxConsumeFlash(): ?array
{
    $flash = $_SESSION['flux_flash'] ?? null;
    unset($_SESSION['flux_flash']);

    return is_array($flash) ? $flash : null;
}

function fluxEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function fluxFindFlux(int $id, int $userId): array
{
    $statement = database()->prepare('SELECT * FROM flux WHERE id = :id AND idutilisateur = :idutilisateur LIMIT 1');
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    $flux = $statement->fetch();
    if (!$flux) {
        throw new FluxNotFoundException('Flux introuvable.');
    }

    return $flux;
}

function fluxListFlux(int $userId): array
{
    $statement = database()->prepare(
        'SELECT f.*,
                (SELECT COUNT(*) FROM flux_versions v WHERE v.idflux = f.id) AS nb_versions,
                (SELECT MAX(v.date_creation) FROM flux_versions v WHERE v.idflux = f.id) AS derniere_version
         FROM flux f
         WHERE f.idutilisateur = :idutilisateur
         ORDER BY f.date_modification DESC, f.id DESC'
    );
    $statement->execute(['idutilisateur' => $userId]);

    return $statement->fetchAll();
}

function fluxFindVersion(int $id, int $userId): array
{
    $statement = database()->prepare(
        'SELECT v.*, f.idutilisateur, f.nom AS nom_flux, f.type AS type_flux
         FROM flux_versions v
         INNER JOIN flux f ON f.id = v.idflux
         WHERE v.id = :id AND f.idutilisateur = :idutilisateur
         LIMIT 1'
    );
    $statement->execute(['id' => $id, 'idutilisateur' => $userId]);
    $version = $statement->fetch();
    if (!$version) {
        throw new FluxNotFoundException('Version introuvable.');
    }

    return $version;
}

function fluxTypeLabel(string $type): string
{
    return [
        'manuel' => 'Fichier manuel',
        'sftp' => 'Fichier SFTP',
        'sql' => 'Requête SQL / JDBC',
    ][$type] ?? $type;
}

function fluxFrequencyLabel(?string $frequency): string
{
    return [
        'jour' => 'Tous les jours',
        'semaine' => 'Toutes les semaines',
        'mois' => 'Tous les mois',
        '2_mois' => 'Tous les 2 mois',
        '3_mois' => 'Tous les 3 mois',
        '4_mois' => 'Tous les 4 mois',
        '6_mois' => 'Tous les 6 mois',
        'annee' => 'Tous les ans',
    ][$frequency ?? ''] ?? 'Collecte manuelle';
}

function fluxFormatDate(?string $value, bool $withTime = true): string
{
    if (!$value) {
        return '—';
    }
    $timestamp = strtotime($value);
    if ($timestamp === false) {
        return $value;
    }

    return date($withTime ? 'd/m/Y à H:i' : 'd/m/Y', $timestamp);
}
