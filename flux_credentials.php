<?php
declare(strict_types=1);

final class FluxConfigurationException extends RuntimeException
{
}

function fluxCredentialKey(): string
{
    $encoded = getenv('FLUX_CREDENTIAL_KEY');
    if (!is_string($encoded) || $encoded === '') {
        throw new FluxConfigurationException('FLUX_CREDENTIAL_KEY doit être configuré pour enregistrer les identifiants SFTP et JDBC.');
    }

    $key = base64_decode($encoded, true);
    if (!is_string($key) || strlen($key) !== 32) {
        throw new FluxConfigurationException('FLUX_CREDENTIAL_KEY doit contenir une clé de 32 octets encodée en base64.');
    }

    return $key;
}

function fluxEncryptSecret(string $plainText): string
{
    if ($plainText === '') {
        return '';
    }

    $iv = random_bytes(12);
    $tag = '';
    $encrypted = openssl_encrypt(
        $plainText,
        'aes-256-gcm',
        fluxCredentialKey(),
        OPENSSL_RAW_DATA,
        $iv,
        $tag,
        '',
        16
    );
    if (!is_string($encrypted)) {
        throw new RuntimeException('Impossible de chiffrer le mot de passe.');
    }

    return base64_encode($iv . $tag . $encrypted);
}

function fluxDecryptSecret(?string $encoded): string
{
    if (!$encoded) {
        return '';
    }

    $payload = base64_decode($encoded, true);
    if (!is_string($payload) || strlen($payload) < 29) {
        throw new RuntimeException('Identifiant chiffré invalide.');
    }

    $iv = substr($payload, 0, 12);
    $tag = substr($payload, 12, 16);
    $encrypted = substr($payload, 28);
    $plainText = openssl_decrypt(
        $encrypted,
        'aes-256-gcm',
        fluxCredentialKey(),
        OPENSSL_RAW_DATA,
        $iv,
        $tag
    );
    if (!is_string($plainText)) {
        throw new RuntimeException('Impossible de déchiffrer le mot de passe.');
    }

    return $plainText;
}

function fluxSafeError(Throwable $error, array $secrets = []): string
{
    $message = trim($error->getMessage());
    foreach ($secrets as $secret) {
        if (is_string($secret) && $secret !== '') {
            $message = str_replace($secret, '***', $message);
        }
    }
    if ($message === '') {
        $message = 'Erreur de collecte inconnue.';
    }

    return function_exists('mb_substr') ? mb_substr($message, 0, 1000) : substr($message, 0, 1000);
}
