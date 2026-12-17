<?php
declare(strict_types=1);

namespace App\Models;

use App\Core\Config;
use App\Core\Database;
use App\Core\HttpException;
use App\Core\Session;

/**
 * Compte de l'Ã©quipe pÃ©dagogique (table board_users).
 * RÃ´les : admin (direction) et professeur.
 */
final class User
{
    public const ROLE_ADMIN = 'admin';
    public const ROLE_PROFESSEUR = 'professeur';
    /** Alias hÃ©ritÃ©s du kanban, pour ne rien casser. */
    public const ROLE_CONTRIBUTOR = 'professeur';
    public const ROLE_JUNIOR = 'professeur';

    private static ?array $current = null;
    private static bool $loaded = false;

    private static function table(): string
    {
        return (string) Config::get('db.prefix', 'board_') . 'users';
    }

    public static function isBoundToBoard(string $role): bool
    {
        return $role === self::ROLE_PROFESSEUR;
    }

    public static function current(): ?array
    {
        if (self::$loaded) {
            return self::$current;
        }
        self::$loaded = true;

        $id = (int) Session::get('user_id', 0);
        if ($id <= 0) {
            return self::$current = null;
        }
        $rows = Database::fetchAll('SELECT * FROM ' . self::table() . ' WHERE id = :id LIMIT 1', ['id' => $id]);
        if ($rows === []) {
            Session::forget('user_id');
            return self::$current = null;
        }
        return self::$current = self::present($rows[0]);
    }

    public static function resetCurrent(): void
    {
        self::$current = null;
        self::$loaded = false;
    }

    public static function requireLogin(): array
    {
        $user = self::current();
        if ($user === null) {
            throw new HttpException(401, 'Connexion requise.');
        }
        return $user;
    }

    public static function requireAdmin(): array
    {
        $user = self::requireLogin();
        if ($user['role'] !== self::ROLE_ADMIN) {
            throw new HttpException(403, 'AccÃ¨s rÃ©servÃ© Ã  l\'administration.');
        }
        return $user;
    }

    public static function byEmail(string $email): ?array
    {
        $rows = Database::fetchAll(
            'SELECT * FROM ' . self::table() . ' WHERE email = :email LIMIT 1',
            ['email' => mb_strtolower(trim($email))]
        );
        return $rows === [] ? null : $rows[0];
    }

    public static function loginThrottleKey(string $identifier): string
    {
        return 'login:' . mb_strtolower(trim($identifier));
    }

    public static function verifyPassword(string $identifier, string $password): ?array
    {
        $user = self::byEmail($identifier);
        if ($user === null) {
            password_verify($password, '$2y$12$0000000000000000000000000000000000000000000000000000');
            return null;
        }
        if (!password_verify($password, (string) $user['password_hash'])) {
            return null;
        }
        if (password_needs_rehash((string) $user['password_hash'], PASSWORD_DEFAULT)) {
            self::updatePassword((int) $user['id'], $password);
        }
        return self::present($user);
    }

    public static function createUser(string $name, ?string $email, string $password, string $role = self::ROLE_PROFESSEUR, ?int $invitedBy = null): int
    {
        $name = trim($name);
        $email = $email !== null ? mb_strtolower(trim($email)) : null;
        if ($email === null || $email === '') {
            throw new \InvalidArgumentException('Un email est requis pour un compte.');
        }
        if (self::byEmail($email) !== null) {
            throw new \InvalidArgumentException('Cet email est dÃ©jÃ  utilisÃ©.');
        }
        $parts = preg_split('/\s+/u', $name, 2) ?: [''];
        $first = $parts[0] !== '' ? $parts[0] : $email;
        $last = $parts[1] ?? '';

        Database::fetchAll(
            'INSERT INTO ' . self::table() . ' (email, password_hash, first_name, last_name, role, created_at)
             VALUES (:email, :hash, :first, :last, :role, NOW())',
            [
                'email' => $email,
                'hash'  => password_hash($password, PASSWORD_DEFAULT),
                'first' => $first,
                'last'  => $last,
                'role'  => $role === self::ROLE_ADMIN ? self::ROLE_ADMIN : self::ROLE_PROFESSEUR,
            ]
        );
        return (int) Database::pdo()->lastInsertId();
    }

    public static function updatePassword(int $id, string $password): void
    {
        Database::fetchAll(
            'UPDATE ' . self::table() . ' SET password_hash = :hash WHERE id = :id',
            ['hash' => password_hash($password, PASSWORD_DEFAULT), 'id' => $id]
        );
    }

    public static function touchLogin(int $id): void
    {
        try {
            Database::fetchAll('UPDATE ' . self::table() . ' SET last_login_at = NOW() WHERE id = :id', ['id' => $id]);
        } catch (\Throwable $e) {
            // colonne absente : sans consÃ©quence
        }
    }

    public static function present(?array $user): ?array
    {
        if ($user === null) {
            return null;
        }
        $first = (string) ($user['first_name'] ?? '');
        $last = (string) ($user['last_name'] ?? '');
        $name = trim($first . ' ' . $last);
        if ($name === '') {
            $name = (string) ($user['email'] ?? 'Compte');
        }
        return [
            'id'         => (int) $user['id'],
            'email'      => (string) ($user['email'] ?? ''),
            'first_name' => $first,
            'last_name'  => $last,
            'name'       => $name,
            'role'       => (string) ($user['role'] ?? self::ROLE_PROFESSEUR),
            'initials'   => mb_strtoupper(mb_substr($first, 0, 1) . mb_substr($last, 0, 1)),
            'theme'      => 'clair',
        ];
    }

    public static function listFor(array $currentUser): array
    {
        return self::listAll();
    }

    public static function listAll(): array
    {
        $rows = Database::fetchAll('SELECT * FROM ' . self::table() . ' ORDER BY last_name ASC, first_name ASC');
        return array_map(static fn (array $r): array => self::present($r), $rows);
    }

    public static function setTheme(int $id, string $theme): void
    {
        // pas de prÃ©fÃ©rence de thÃ¨me dans board_users
    }

    public static function remove(int $id): int
    {
        Database::fetchAll('DELETE FROM ' . self::table() . ' WHERE id = :id', ['id' => $id]);
        return 1;
    }

    public static function countAdmins(): int
    {
        $rows = Database::fetchAll(
            'SELECT COUNT(*) AS n FROM ' . self::table() . ' WHERE role = :role',
            ['role' => self::ROLE_ADMIN]
        );
        return (int) ($rows[0]['n'] ?? 0);
    }

    public static function countAll(): int
    {
        $rows = Database::fetchAll('SELECT COUNT(*) AS n FROM ' . self::table());
        return (int) ($rows[0]['n'] ?? 0);
    }
}
