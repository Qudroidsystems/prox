<?php

namespace App\Support;

use RuntimeException;

/**
 * Signs licences and trials with Ed25519 (PHP sodium). The app holds the public key and checks the
 * signature offline, so a licence file cannot be made or changed by anyone without the secret key.
 *
 * A token is base64url(JSON) "." base64url(signature of the JSON).
 */
class Signer
{
    public static function enabled(): bool
    {
        return self::secret() !== null;
    }

    private static function secret(): ?string
    {
        $b = base64_decode((string) config('xpro.sign_secret'), true);
        return $b !== false && strlen($b) === SODIUM_CRYPTO_SIGN_SECRETKEYBYTES ? $b : null;
    }

    public static function publicKey(): string
    {
        $s = self::secret() ?? throw new RuntimeException('XPRO_SIGN_SECRET is not set (php artisan xpro:keys --write).');
        return base64_encode(sodium_crypto_sign_publickey_from_secretkey($s));
    }

    public static function sign(array $payload): string
    {
        $s = self::secret() ?? throw new RuntimeException('XPRO_SIGN_SECRET is not set (php artisan xpro:keys --write).');
        $json = json_encode($payload, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);
        return self::b64($json) . '.' . self::b64(sodium_crypto_sign_detached($json, $s));
    }

    /** The payload, when the token is genuine (used by the tests and the admin "check a token" tool). */
    public static function verify(string $token, ?string $publicKey = null): ?array
    {
        [$body, $sig] = array_pad(explode('.', $token, 2), 2, '');
        $json = self::unb64($body);
        $sig = self::unb64($sig);
        $pk = base64_decode($publicKey ?? self::publicKey(), true);
        if ($json === false || $sig === false || strlen($sig) !== 64 || ! $pk) {
            return null;
        }
        return sodium_crypto_sign_verify_detached($sig, $json, $pk) ? json_decode($json, true) : null;
    }

    public static function b64(string $s): string
    {
        return rtrim(strtr(base64_encode($s), '+/', '-_'), '=');
    }

    public static function unb64(string $s): string|false
    {
        return base64_decode(strtr($s, '-_', '+/'), true);
    }

    /** A new key pair: [secret, public], both base64. */
    public static function newKeys(): array
    {
        $kp = sodium_crypto_sign_keypair();
        return [base64_encode(sodium_crypto_sign_secretkey($kp)), base64_encode(sodium_crypto_sign_publickey($kp))];
    }
}
