<?php
declare(strict_types=1);

namespace App\Core;

/** Accès en lecture à la configuration, en notation pointée (« db.host »). */
final class Config
{
    private static array $data = [];

    public static function load(array $config): void
    {
        self::$data = self::normalize($config);
    }

    /**
     * La configuration livrée nomme les identifiants « name », « user » et « pass » ;
     * le code lit « database », « username » et « password ». On accepte les deux.
     */
    private static function normalize(array $config): array
    {
        // L'adresse de base suit le dossier reellement servi : le projet peut etre
        // deploye sous /kompboard alors que la configuration vient de /kanban.
        $script = (string) ($_SERVER['SCRIPT_NAME'] ?? '');
        if ($script !== '') {
            $dir = str_replace('\\', '/', dirname($script));
            if ($dir === '.' || $dir === '/') {
                $dir = '';
            }
            if (!isset($config['app']) || !is_array($config['app'])) {
                $config['app'] = [];
            }
            $config['app']['base_url'] = $dir;
        }

        if (!isset($config['db']) || !is_array($config['db'])) {
            return $config;
        }

        $db = $config['db'];
        $aliases = [
            'database' => ['name', 'dbname'],
            'username' => ['user', 'login'],
            'password' => ['pass', 'passwd'],
        ];

        foreach ($aliases as $canonical => $sources) {
            if (isset($db[$canonical]) && $db[$canonical] !== '') {
                continue;
            }
            foreach ($sources as $source) {
                if (isset($db[$source]) && $db[$source] !== '') {
                    $db[$canonical] = $db[$source];
                    break;
                }
            }
        }

        $config['db'] = $db;

        return $config;
    }

    public static function get(?string $key = null, mixed $default = null): mixed
    {
        if ($key === null) {
            return self::$data;
        }
        $value = self::$data;
        foreach (explode('.', $key) as $segment) {
            if (!is_array($value) || !array_key_exists($segment, $value)) {
                return $default;
            }
            $value = $value[$segment];
        }

        return $value;
    }

    public static function all(): array
    {
        return self::$data;
    }

    /** Active/désactive une option à chaud (utilisé par l'installateur). */
    public static function set(string $key, mixed $value): void
    {
        $segments = explode('.', $key);
        $ref = &self::$data;
        foreach ($segments as $segment) {
            if (!isset($ref[$segment]) || !is_array($ref[$segment])) {
                $ref[$segment] = [];
            }
            $ref = &$ref[$segment];
        }
        $ref = $value;
    }
}
