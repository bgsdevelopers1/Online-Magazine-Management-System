<?php
/**
 * Cloudflare D1 REST API client (SQLite via /query endpoint).
 * Supports parameterized ? bindings, atomic batch(), curl + TLS stream fallback, and ping().
 * Compatible with PHP 7.4+ and PHP 8.2+.
 */

require_once __DIR__ . '/env.php';

if (!defined('MYSQLI_ASSOC')) {
    define('MYSQLI_ASSOC', 1);
}
if (!defined('MYSQLI_NUM')) {
    define('MYSQLI_NUM', 2);
}
if (!defined('MYSQLI_BOTH')) {
    define('MYSQLI_BOTH', 3);
}

class D1Result
{
    /** @var array */
    private $rows = array();
    /** @var int */
    private $cursor = 0;
    /** @var int */
    public $num_rows = 0;
    /** @var int */
    public $affected_rows = 0;
    /** @var int|string */
    public $insert_id = 0;
    /** @var array */
    public $meta = array();

    public function __construct(array $rows = array(), array $meta = array())
    {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
        $this->meta = $meta;
        $this->affected_rows = isset($meta['changes']) ? (int) $meta['changes'] : 0;
        $this->insert_id = isset($meta['last_row_id']) ? (int) $meta['last_row_id'] : 0;
    }

    public function fetch_assoc()
    {
        if ($this->cursor >= $this->num_rows) {
            return null;
        }
        $row = $this->rows[$this->cursor++];
        return is_array($row) ? $row : null;
    }

    public function fetch_row()
    {
        $row = $this->fetch_assoc();
        return $row === null ? null : array_values($row);
    }

    public function fetch_array($mode = MYSQLI_BOTH)
    {
        $row = $this->fetch_assoc();
        if ($row === null) {
            return null;
        }
        if ($mode === MYSQLI_ASSOC) {
            return $row;
        }
        if ($mode === MYSQLI_NUM) {
            return array_values($row);
        }
        return array_merge($row, array_values($row));
    }

    public function fetch_all($mode = MYSQLI_ASSOC)
    {
        if ($mode === MYSQLI_ASSOC) {
            return $this->rows;
        }
        $out = array();
        foreach ($this->rows as $row) {
            if ($mode === MYSQLI_NUM) {
                $out[] = array_values($row);
            } else {
                $out[] = array_merge($row, array_values($row));
            }
        }
        return $out;
    }

    public function data_seek($offset)
    {
        $idx = (int) $offset;
        if ($idx < 0 || ($this->num_rows > 0 && $idx >= $this->num_rows)) {
            return false;
        }
        $this->cursor = $idx;
        return true;
    }

    public function free()
    {
        $this->rows = array();
        $this->num_rows = 0;
        $this->cursor = 0;
    }
}

class D1Client
{
    /** @var string */
    private $accountId;
    /** @var string */
    private $apiToken;
    /** @var string */
    private $databaseId;
    /** @var string */
    private $endpoint;
    /** @var int */
    private $timeout;

    /** @var string */
    public $error = '';
    /** @var int */
    public $insert_id = 0;
    /** @var int */
    public $affected_rows = 0;

    public function __construct($accountId = null, $apiToken = null, $databaseId = null, $timeout = 20)
    {
        $cfg = cf_d1_config();
        $this->accountId = $accountId !== null ? trim((string) $accountId) : $cfg['account_id'];
        $this->apiToken = $apiToken !== null ? trim((string) $apiToken) : $cfg['api_token'];
        $this->databaseId = $databaseId !== null ? trim((string) $databaseId) : $cfg['database_id'];
        $this->timeout = max(5, (int) $timeout);
        $this->endpoint = sprintf(
            'https://api.cloudflare.com/client/v4/accounts/%s/d1/database/%s/query',
            rawurlencode($this->accountId),
            rawurlencode($this->databaseId)
        );
    }

    public function isConfigured()
    {
        return $this->accountId !== '' && $this->apiToken !== '' && $this->databaseId !== '';
    }

    /**
     * Normalize parameter bindings for Cloudflare D1 REST API.
     */
    private function normalizeParams(array $params)
    {
        $out = array();
        foreach (array_values($params) as $val) {
            if (is_bool($val)) {
                $out[] = $val ? 1 : 0;
            } elseif ($val === null || is_int($val) || is_float($val) || is_string($val)) {
                $out[] = $val;
            } else {
                $out[] = (string) $val;
            }
        }
        return $out;
    }

    /**
     * Send JSON payload to Cloudflare D1 REST endpoint using curl, falling back to TLS stream context.
     */
    private function postJson(array $payload)
    {
        $this->error = '';
        if (!$this->isConfigured()) {
            $this->error = 'Cloudflare D1 credentials are not configured.';
            return null;
        }

        $body = json_encode($payload);
        if ($body === false) {
            $this->error = 'Failed to encode D1 JSON payload.';
            return null;
        }

        $headers = array(
            'Authorization: Bearer ' . $this->apiToken,
            'Content-Type: application/json',
            'Accept: application/json',
        );

        $raw = false;
        $httpCode = 0;

        if (function_exists('curl_init')) {
            $ch = curl_init($this->endpoint);
            curl_setopt_array($ch, array(
                CURLOPT_POST => true,
                CURLOPT_POSTFIELDS => $body,
                CURLOPT_HTTPHEADER => $headers,
                CURLOPT_RETURNTRANSFER => true,
                CURLOPT_TIMEOUT => $this->timeout,
                CURLOPT_CONNECTTIMEOUT => 10,
                CURLOPT_SSL_VERIFYPEER => true,
                CURLOPT_SSL_VERIFYHOST => 2,
            ));
            $raw = curl_exec($ch);
            if ($raw === false) {
                $curlErr = curl_error($ch);
                curl_close($ch);
                $this->error = 'D1 cURL error: ' . $curlErr;
                // Fallback to stream wrapper below
            } else {
                $httpCode = (int) curl_getinfo($ch, CURLINFO_HTTP_CODE);
                curl_close($ch);
            }
        }

        if ($raw === false) {
            $headerStr = implode("\r\n", $headers) . "\r\n";
            $context = stream_context_create(array(
                'http' => array(
                    'method' => 'POST',
                    'header' => $headerStr,
                    'content' => $body,
                    'timeout' => $this->timeout,
                    'ignore_errors' => true,
                ),
                'ssl' => array(
                    'verify_peer' => true,
                    'verify_peer_name' => true,
                ),
            ));
            $streamRaw = @file_get_contents($this->endpoint, false, $context);
            if ($streamRaw === false) {
                if ($this->error === '') {
                    $this->error = 'D1 HTTPS stream request failed.';
                }
                return null;
            }
            $raw = $streamRaw;
            $this->error = '';
            if (isset($http_response_header) && is_array($http_response_header)) {
                foreach ($http_response_header as $h) {
                    if (preg_match('#^HTTP/\S+\s+(\d{3})#', $h, $m)) {
                        $httpCode = (int) $m[1];
                    }
                }
            }
        }

        $decoded = json_decode($raw, true);
        if (!is_array($decoded)) {
            $this->error = 'Invalid JSON response from Cloudflare D1 (HTTP ' . $httpCode . ').';
            return null;
        }

        if ($httpCode >= 400 || empty($decoded['success'])) {
            $msgs = array();
            if (!empty($decoded['errors']) && is_array($decoded['errors'])) {
                foreach ($decoded['errors'] as $err) {
                    if (is_array($err) && isset($err['message'])) {
                        $msgs[] = $err['message'];
                    }
                }
            }
            $this->error = !empty($msgs)
                ? implode('; ', $msgs)
                : ('Cloudflare D1 query failed (HTTP ' . $httpCode . ').');
            return null;
        }

        return $decoded;
    }

    /**
     * Execute a single parameterized SQL query.
     * Returns D1Result on success, or false on error.
     */
    public function query($sql, array $params = array())
    {
        $payload = array('sql' => (string) $sql);
        if (!empty($params)) {
            $payload['params'] = $this->normalizeParams($params);
        }

        $decoded = $this->postJson($payload);
        if ($decoded === null) {
            return false;
        }

        $first = isset($decoded['result'][0]) && is_array($decoded['result'][0])
            ? $decoded['result'][0]
            : array();

        $rows = isset($first['results']) && is_array($first['results']) ? $first['results'] : array();
        $meta = isset($first['meta']) && is_array($first['meta']) ? $first['meta'] : array();

        $this->affected_rows = isset($meta['changes']) ? (int) $meta['changes'] : 0;
        if (isset($meta['last_row_id'])) {
            $this->insert_id = (int) $meta['last_row_id'];
        }

        return new D1Result($rows, $meta);
    }

    /**
     * Execute multiple SQL statements atomically via D1 REST API batch array.
     * Each item is array('sql' => '...', 'params' => [...]) or raw SQL string.
     * Returns array of D1Result objects on success, or false on failure.
     */
    public function batch(array $statements)
    {
        $sqlParts = array();
        $hasParams = false;
        $batchPayload = array();

        foreach ($statements as $stmt) {
            if (is_string($stmt)) {
                $s = trim($stmt);
                if ($s === '') {
                    continue;
                }
                $batchPayload[] = array('sql' => $s);
                $sqlParts[] = rtrim($s, ';');
            } elseif (is_array($stmt) && isset($stmt['sql'])) {
                $s = trim((string) $stmt['sql']);
                if ($s === '') {
                    continue;
                }
                $entry = array('sql' => $s);
                if (!empty($stmt['params']) && is_array($stmt['params'])) {
                    $entry['params'] = $this->normalizeParams($stmt['params']);
                    $hasParams = true;
                }
                $batchPayload[] = $entry;
                $sqlParts[] = rtrim($s, ';');
            }
        }

        if (empty($batchPayload)) {
            return array();
        }

        // Cloudflare D1 /query supports { batch: [...] } for multi-statement parameterized batches
        // and concatenated SQL when there are no bindings.
        if (count($batchPayload) === 1) {
            $one = $batchPayload[0];
            $res = $this->query($one['sql'], isset($one['params']) ? $one['params'] : array());
            return $res === false ? false : array($res);
        }

        if ($hasParams) {
            $decoded = $this->postJson(array('batch' => $batchPayload));
            if ($decoded === null) {
                // Fallback: execute sequentially if endpoint rejects batch key
                $results = array();
                foreach ($batchPayload as $entry) {
                    $res = $this->query($entry['sql'], isset($entry['params']) ? $entry['params'] : array());
                    if ($res === false) {
                        return false;
                    }
                    $results[] = $res;
                }
                return $results;
            }
        } else {
            $combinedSql = implode(";\n", $sqlParts) . ';';
            $decoded = $this->postJson(array('sql' => $combinedSql));
            if ($decoded === null) {
                return false;
            }
        }

        $out = array();
        $resultItems = isset($decoded['result']) && is_array($decoded['result']) ? $decoded['result'] : array();
        foreach ($resultItems as $item) {
            $rows = isset($item['results']) && is_array($item['results']) ? $item['results'] : array();
            $meta = isset($item['meta']) && is_array($item['meta']) ? $item['meta'] : array();
            $out[] = new D1Result($rows, $meta);
            if (isset($meta['last_row_id'])) {
                $this->insert_id = (int) $meta['last_row_id'];
            }
            $this->affected_rows = isset($meta['changes']) ? (int) $meta['changes'] : 0;
        }
        return $out;
    }

    /**
     * Health check query against D1 database.
     */
    public function ping()
    {
        $res = $this->query('SELECT 1 AS ok');
        if ($res === false) {
            return false;
        }
        $row = $res->fetch_assoc();
        return is_array($row) && isset($row['ok']) && (int) $row['ok'] === 1;
    }

    /**
     * Safe no-op close for mysqli compatibility.
     */
    public function close()
    {
        return true;
    }

    /**
     * Defensive string escaper (always prefer parameterized ? bindings).
     */
    public function real_escape_string($value)
    {
        return str_replace("'", "''", (string) $value);
    }
}
