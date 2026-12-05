<?php

namespace App\Helpers;

use Firebase\JWT\JWT as FirebaseJWT;
use Firebase\JWT\Key;
use Psr\Http\Message\ServerRequestInterface;

class JWT
{
    private string $key;

    private string $algorithm = 'HS256';

    public function __construct()
    {
        $this->key = $_ENV['JWT_SECRET']
            ?: 'random_long_key_for_jwt_secret_hashing';
    }

    /**
     * Generate an access token.
     *
     * encode($data);       // Default expiry from environment (minutes)
     * encode($data, 30);   // 30 minutes
     * encode($data, 1440); // 24 hours
     * encode($data, 0);    // Lifetime
     */
    public function encode(array $data, ?int $time = null): string
    {
        $issuedAt = time();

        $minutes = $time ?? (int) $_ENV['JWT_EXPIRATION'];

        $payload = [
            'iat'  => $issuedAt,
            'data' => $data,
        ];

        if ($minutes > 0) {
            $payload['exp'] = $issuedAt + ($minutes * 60);
        }

        return FirebaseJWT::encode($payload, $this->key, $this->algorithm);
    }

    /**
     * Decode a JWT.
     *
     * Returns decoded payload or an error message.
     */
    public function decode(string $token): object|string
    {
        try {
            return FirebaseJWT::decode(
                $token,
                new Key($this->key, $this->algorithm)
            );
        } catch (\Throwable $e) {
            return $e->getMessage();
        }
    }

    /**
     * Extract Bearer token from request.
     */
    private function getToken(ServerRequestInterface $request): ?string
    {
        $authHeader = $request->getHeaderLine('Authorization');

        if (!preg_match('/^Bearer\s+(.+)$/i', trim($authHeader), $matches)) {
            return null;
        }

        $token = trim($matches[1]);

        return $token !== '' ? $token : null;
    }

    /**
     * Get decoded token data.
     */
    public function getDecoded(ServerRequestInterface $request): object|false
    {
        $token = $this->getToken($request);

        if ($token === null) {
            return false;
        }

        $decoded = $this->decode($token);

        if (
            is_string($decoded) ||
            empty($decoded->data)
        ) {
            return false;
        }

        return $decoded->data;
    }


    /**
     * Generate a refresh token.
     *
     * JWT_REFRESH_EXPIRATION is in seconds.
     */
    public function refresh_token(array $data): string
    {
        $issuedAt = time();

        $payload = [
            'iat'  => $issuedAt,
            'exp'  => $issuedAt + (int) $_ENV['JWT_REFRESH_EXPIRATION'],
            'data' => $data,
        ];

        return FirebaseJWT::encode($payload, $this->key, $this->algorithm);
    }
}
