<?php
/**
 * Environment variable loader (.env) with Render/system env precedence.
 * Supports both CLOUDFLARE_* and CF_* naming conventions.
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

if (!function_exists('load_env_file')) {
    function load_env_file($path = null)
    {
        if ($path === null) {
            $path = dirname(__DIR__) . '/.env';
        }
        if (!is_file($path) || !is_readable($path)) {
            return;
        }

        $lines = file($path, FILE_IGNORE_NEW_LINES | FILE_SKIP_EMPTY_LINES);
        if (!is_array($lines)) {
            return;
        }

        foreach ($lines as $line) {
            $trimmed = trim($line);
            if ($trimmed === '' || $trimmed[0] === '#') {
                continue;
            }
            if (strpos($trimmed, 'export ') === 0) {
                $trimmed = trim(substr($trimmed, 7));
            }
            $eqPos = strpos($trimmed, '=');
            if ($eqPos === false) {
                continue;
            }
            $key = trim(substr($trimmed, 0, $eqPos));
            $value = trim(substr($trimmed, $eqPos + 1));

            if ($key === '') {
                continue;
            }

            // Strip matching surrounding quotes
            $len = strlen($value);
            if ($len >= 2) {
                $first = $value[0];
                $last = $value[$len - 1];
                if (($first === '"' && $last === '"') || ($first === "'" && $last === "'")) {
                    $value = substr($value, 1, -1);
                }
            }

            // Never overwrite existing environment variables (e.g., Render / Docker env)
            $existing = getenv($key);
            if ($existing !== false || array_key_exists($key, $_ENV) || array_key_exists($key, $_SERVER)) {
                continue;
            }

            putenv($key . '=' . $value);
            $_ENV[$key] = $value;
            $_SERVER[$key] = $value;
        }
    }
}

if (!function_exists('env_get')) {
    function env_get(array $keys, $default = null)
    {
        foreach ($keys as $key) {
            $val = getenv($key);
            if ($val !== false && $val !== '') {
                return $val;
            }
            if (isset($_ENV[$key]) && $_ENV[$key] !== '') {
                return $_ENV[$key];
            }
            if (isset($_SERVER[$key]) && $_SERVER[$key] !== '') {
                return $_SERVER[$key];
            }
        }
        return $default;
    }
}

if (!function_exists('cf_d1_config')) {
    function cf_d1_config()
    {
        return array(
            'account_id' => trim((string) env_get(array('CLOUDFLARE_ACCOUNT_ID', 'CF_ACCOUNT_ID'), '')),
            'api_token' => trim((string) env_get(array('CLOUDFLARE_API_TOKEN', 'CF_API_TOKEN', 'API_TOKEN'), '')),
            'database_id' => trim((string) env_get(array('CLOUDFLARE_D1_DATABASE_ID', 'CF_D1_DATABASE_ID', 'D1_DATABASE_ID'), '')),
        );
    }
}

load_env_file();
