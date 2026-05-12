<?php

namespace App\Security;

final class JavaBcryptHasher
{
    private const COST = 12;

    public function hash(string $plainPassword): string
    {
        $hash = password_hash($plainPassword, PASSWORD_BCRYPT, [
            'cost' => self::COST,
        ]);

        if ($hash === false) {
            throw new \RuntimeException('Unable to generate a BCrypt password hash.');
        }

        return str_replace('$2y$', '$2a$', $hash);
    }

    public function verify(string $plainPassword, string $hashedPassword): bool
    {
        return password_verify($plainPassword, $hashedPassword);
    }

    public function isBcryptHash(?string $password): bool
    {
        return $password !== null
            && (
                str_starts_with($password, '$2a$')
                || str_starts_with($password, '$2b$')
                || str_starts_with($password, '$2y$')
            );
    }
}
