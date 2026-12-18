<?php
declare(strict_types=1);

namespace App\Core;

/**
 * Schema de la base.
 *
 * L'etat n'est pas suivi dans une table : la base elle-meme fait foi.
 * Les fichiers schema/NNN_*.sql sont idempotents (CREATE TABLE IF NOT EXISTS,
 * CREATE OR REPLACE VIEW) et peuvent donc etre rejoues a tout moment.
 */
final class Schema
{
    /** Prefixe reserve : KompBoard n'ecrit jamais en dehors de ses tables. */
    public const PREFIX = 'board_';

    /** @return array<int, string> chemins absolus tries */
    public static function files(): array
    {
        $files = glob(BASE_PATH . '/schema/*.sql') ?: [];
        sort($files, SORT_STRING);

        return array_values($files);
    }

    /**
     * Objets declares par un fichier, dans l'ordre d'apparition.
     *
     * @return array<string, string> nom => 'table'|'vue'
     */
    public static function objects(string $sql): array
    {
        $objects = [];
        if (preg_match_all('/CREATE\\s+TABLE\\s+IF\\s+NOT\\s+EXISTS\\s+`?([A-Za-z0-9_]+)`?/i', $sql, $matches)) {
            foreach ($matches[1] as $name) {
                $objects[$name] = 'table';
            }
        }
        if (preg_match_all('/CREATE\\s+(?:OR\\s+REPLACE\\s+)?VIEW\\s+`?([A-Za-z0-9_]+)`?/i', $sql, $matches)) {
            foreach ($matches[1] as $name) {
                $objects[$name] = 'vue';
            }
        }

        return $objects;
    }

    /** @return array<int, string> instructions SQL d'un fichier, commentaires retires */
    public static function statements(string $sql): array
    {
        $lines = preg_split('/\\R/', $sql) ?: [];
        $kept = [];
        foreach ($lines as $line) {
            $trimmed = ltrim($line);
            if ($trimmed === '' || str_starts_with($trimmed, '--')) {
                continue;
            }
            $kept[] = $line;
        }

        $statements = [];
        foreach (explode(';', implode("\n", $kept)) as $chunk) {
            $chunk = trim($chunk);
            if ($chunk !== '') {
                $statements[] = $chunk;
            }
        }

        return $statements;
    }

    /** @return array<string, true> objets presents dans la base courante */
    /** Tables de l ancien kanban, non prefixees, encore presentes en base. */
    public const LEGACY_TABLES = [
        'activities', 'attachments', 'boards', 'card_labels', 'card_members', 'cards',
        'checklist_items', 'columns', 'comments', 'folders', 'invitation_codes', 'labels',
        'login_attempts', 'member_notifications', 'member_view_links', 'notifications', 'users',
    ];

    /** @return array<int, string> tables heritees effectivement presentes */
    public static function legacyTables(): array
    {
        $present = self::existing();
        $found = [];
        foreach (self::LEGACY_TABLES as $table) {
            if (isset($present[$table])) {
                $found[] = $table;
            }
        }
        return $found;
    }

    /** Supprime les tables heritees. Les tables rncp_/reac_/ref_ ne sont jamais touchees. */
    public static function dropLegacy(): array
    {
        $dropped = [];
        $pdo = Database::pdo();
        $pdo->exec('SET FOREIGN_KEY_CHECKS = 0');
        try {
            foreach (self::legacyTables() as $table) {
                $pdo->exec('DROP TABLE IF EXISTS `' . $table . '`');
                $dropped[] = $table;
            }
        } finally {
            $pdo->exec('SET FOREIGN_KEY_CHECKS = 1');
        }
        return $dropped;
    }

    public static function existing(): array
    {
        $rows = Database::fetchAll(
            'SELECT TABLE_NAME AS name FROM information_schema.TABLES WHERE TABLE_SCHEMA = DATABASE()
             UNION
             SELECT TABLE_NAME AS name FROM information_schema.VIEWS WHERE TABLE_SCHEMA = DATABASE()'
        );
        $present = [];
        foreach ($rows as $row) {
            $present[(string) $row['name']] = true;
        }

        return $present;
    }

    /**
     * Etat du schema, fichier par fichier.
     *
     * @return array{complete:bool, files:array<int, array{file:string, objects:int, missing:array<int,string>}>, missing:int}
     */
    public static function status(): array
    {
        $present = self::existing();
        $files = [];
        $missingTotal = 0;

        foreach (self::files() as $path) {
            $objects = self::objects((string) file_get_contents($path));
            $missing = [];
            foreach (array_keys($objects) as $name) {
                if (!str_starts_with($name, self::PREFIX)) {
                    throw new \RuntimeException('Objet hors prefixe ' . self::PREFIX . ' : ' . $name);
                }
                if (!isset($present[$name])) {
                    $missing[] = $name;
                }
            }
            $missingTotal += count($missing);
            $files[] = [
                'file' => basename($path),
                'objects' => count($objects),
                'missing' => $missing,
            ];
        }

        return ['complete' => $missingTotal === 0, 'files' => $files, 'missing' => $missingTotal];
    }

    /** Applique les fichiers dont au moins un objet manque. @return int instructions executees */
    public static function install(): int
    {
        $lock = 'kompboard-schema-' . substr(hash('sha256', (string) Config::get('db.database', '')), 0, 40);
        $locked = (int) Database::fetchColumn('SELECT GET_LOCK(:name, 0)', ['name' => $lock]);
        if ($locked !== 1) {
            throw new \RuntimeException('Une installation du schema est deja en cours.');
        }

        $pdo = Database::pdo();
        $executed = 0;

        try {
            $paths = self::files();
            $status = self::status();
            foreach ($status['files'] as $index => $file) {
                if ($file['missing'] === []) {
                    continue;
                }
                foreach (self::statements((string) file_get_contents($paths[$index])) as $statement) {
                    try {
                        $pdo->exec($statement);
                        $executed++;
                    } catch (\Throwable $exception) {
                        throw new \RuntimeException($file['file'] . ' : ' . $exception->getMessage(), 0, $exception);
                    }
                }
            }
            self::writeVersion();

            return $executed;
        } finally {
            Database::fetchColumn('SELECT RELEASE_LOCK(:name)', ['name' => $lock]);
        }
    }

    /** Empreinte des fichiers de schema actuellement sur le disque. */
    public static function fingerprint(): string
    {
        $parts = [];
        foreach (self::files() as $path) {
            $parts[] = basename($path) . ':' . hash_file('sha256', $path);
        }

        return substr(hash('sha256', implode('|', $parts)), 0, 32);
    }

    /** Version appliquee lors de la derniere installation reussie, ou null. */
    public static function version(): ?string
    {
        $file = self::versionFile();
        if (!is_file($file)) {
            return null;
        }
        $value = trim((string) file_get_contents($file));

        return $value === '' ? null : $value;
    }

    /** Vrai quand les fichiers du disque different de la version installee. */
    public static function outdated(): bool
    {
        return self::version() !== self::fingerprint();
    }

    private static function writeVersion(): void
    {
        $directory = BASE_PATH . '/storage';
        if (!is_dir($directory)) {
            @mkdir($directory, 0775, true);
        }
        if (@file_put_contents(self::versionFile(), self::fingerprint() . "\n" . date('c') . "\n", LOCK_EX) === false) {
            throw new \RuntimeException('Impossible d ecrire storage/schema.version.');
        }
    }

    private static function versionFile(): string
    {
        return BASE_PATH . '/storage/schema.version';
    }
}
