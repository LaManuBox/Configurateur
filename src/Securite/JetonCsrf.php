<?php

// Jeton anti-CSRF : vérifie que le formulaire reçu vient bien de notre site.

declare(strict_types=1);

namespace App\Securite;

final class JetonCsrf
{
    private const KEY = 'jeton_csrf';

    public static function generate(): string
    {
        self::startSession();
        if (empty($_SESSION[self::KEY])) {
            $_SESSION[self::KEY] = bin2hex(random_bytes(32));
        }
        return $_SESSION[self::KEY];
    }

    public static function verify(?string $token): bool
    {
        self::startSession();
        $expected = $_SESSION[self::KEY] ?? '';
        // hash_equals compare en temps constant (pas de fuite d'information par la durée)
        return is_string($token) && $expected !== '' && hash_equals($expected, $token);
    }

    private static function startSession(): void
    {
        if (session_status() !== PHP_SESSION_ACTIVE) {
            session_start();
        }
    }
}
