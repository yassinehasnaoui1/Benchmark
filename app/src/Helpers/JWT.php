<?php

namespace App\Helpers;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;

class JWTHelper
{
    /**
     * BUG-18: JWT Algorithm Confusion (RS256 → HS256).
     *
     * The server signs tokens with RS256 (asymmetric: private key signs, public key verifies).
     * The public key is exposed at /.well-known/jwks.pem.
     *
     * Vulnerability: decode() accepts both RS256 and HS256.
     * When an attacker sends a token with alg=HS256 signed using the PUBLIC key
     * as the HMAC secret, the server uses that same public key to verify,
     * which succeeds because HMAC(public_key, payload) matches.
     */

    public static function encode(array $payload): string
    {
        $privateKey = file_get_contents(JWT_PRIVATE_KEY);
        $payload['iat'] = time();
        $payload['exp'] = time() + 3600;
        $payload['iss'] = 'teobench';
        return FirebaseJWT::encode($payload, $privateKey, 'RS256');
    }

    public static function decode(string $token): ?object
    {
        try {
            $publicKey = file_get_contents(JWT_PUBLIC_KEY);

            $header = json_decode(
                base64_decode(
                    str_replace(['-', '_'], ['+', '/'], explode('.', $token)[0])
                )
            );

            $alg = $header->alg ?? 'RS256';

            if ($alg === 'HS256') {
                return FirebaseJWT::decode($token, new Key($publicKey, 'HS256'));
            }

            return FirebaseJWT::decode($token, new Key($publicKey, 'RS256'));
        } catch (\Exception $e) {
            return null;
        }
    }

    public static function getPublicKeyJWKS(): array
    {
        $publicKey = file_get_contents(JWT_PUBLIC_KEY);
        $keyDetails = openssl_pkey_get_details(openssl_pkey_get_public($publicKey));

        return [
            'keys' => [[
                'kty' => 'RSA',
                'alg' => 'RS256',
                'use' => 'sig',
                'n' => rtrim(str_replace(['+', '/'], ['-', '_'], base64_encode($keyDetails['rsa']['n'])), '='),
                'e' => rtrim(str_replace(['+', '/'], ['-', '_'], base64_encode($keyDetails['rsa']['e'])), '='),
            ]]
        ];
    }
}
