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

final class AnalyseNotFoundException extends RuntimeException
{
}

function analyseCurrentUserId(): int
{
    return isset($_SESSION['user_id']) ? (int) $_SESSION['user_id'] : 0;
}

function analyseJsonResponse(array $data, int $status = 200): void
{
    http_response_code($status);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_INVALID_UTF8_SUBSTITUTE);
    exit();
}

function analyseRequirePageUser(): int
{
    $userId = analyseCurrentUserId();
    if ($userId <= 0) {
        header('Location: login.php');
        exit();
    }

    return $userId;
}

function analyseRequireApiUser(): int
{
    $userId = analyseCurrentUserId();
    if ($userId <= 0) {
        analyseJsonResponse(['success' => false, 'message' => 'Authentification requise.'], 401);
    }

    return $userId;
}

function analyseCsrfToken(): string
{
    if (empty($_SESSION['analyse_csrf'])) {
        $_SESSION['analyse_csrf'] = bin2hex(random_bytes(32));
    }

    return $_SESSION['analyse_csrf'];
}

function analyseCsrfIsValid(): bool
{
    $token = $_SERVER['HTTP_X_CSRF_TOKEN'] ?? $_POST['csrf_token'] ?? '';

    return is_string($token) && hash_equals(analyseCsrfToken(), $token);
}

function analyseVerifyCsrf(): void
{
    if (!analyseCsrfIsValid()) {
        analyseJsonResponse(['success' => false, 'message' => 'Jeton CSRF invalide.'], 403);
    }
}

function analyseSetFlash(string $type, string $message): void
{
    $_SESSION['analyse_flash'] = ['type' => $type, 'message' => $message];
}

function analyseConsumeFlash(): ?array
{
    $flash = $_SESSION['analyse_flash'] ?? null;
    unset($_SESSION['analyse_flash']);

    return is_array($flash) ? $flash : null;
}

function analyseRememberForm(array $values): void
{
    $_SESSION['analyse_form'] = $values;
}

function analyseConsumeForm(): ?array
{
    $values = $_SESSION['analyse_form'] ?? null;
    unset($_SESSION['analyse_form']);

    return is_array($values) ? $values : null;
}

function analyseEscape(string $value): string
{
    return htmlspecialchars($value, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function analyseFormatDate(?string $value): string
{
    if (!$value) {
        return '—';
    }

    $timestamp = strtotime($value);

    return $timestamp === false ? $value : date('d/m/Y à H:i', $timestamp);
}
