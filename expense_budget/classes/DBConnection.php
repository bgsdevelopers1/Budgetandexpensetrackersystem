<?php
if (!defined('DB_SERVER')) {
    require_once(__DIR__ . '/../initialize.php');
}

/**
 * Result wrapper mimicking mysqli_result for Cloudflare D1 responses.
 */
class D1Result {
    private array $rows;
    private int $pointer = 0;
    public int $num_rows = 0;

    public function __construct(array $rows = []) {
        $this->rows = array_values($rows);
        $this->num_rows = count($this->rows);
    }

    public function fetch_assoc(): ?array {
        if ($this->pointer >= $this->num_rows) {
            return null;
        }
        return $this->rows[$this->pointer++];
    }

    public function fetch_row(): ?array {
        $assoc = $this->fetch_assoc();
        return $assoc !== null ? array_values($assoc) : null;
    }

    public function fetch_array(): ?array {
        $assoc = $this->fetch_assoc();
        if ($assoc === null) {
            return null;
        }
        $both = [];
        $i = 0;
        foreach ($assoc as $k => $v) {
            $both[$i++] = $v;
            $both[$k] = $v;
        }
        return $both;
    }

    public function data_seek(int $offset = 0): bool {
        if ($offset < 0 || $offset >= $this->num_rows) {
            return false;
        }
        $this->pointer = $offset;
        return true;
    }

    public function free(): void {
        $this->rows = [];
        $this->num_rows = 0;
        $this->pointer = 0;
    }
}

/**
 * Lightweight mysqli-compatible client backed by the Cloudflare D1 REST API.
 */
class D1Client {
    private string $accountId;
    private string $databaseId;
    private string $apiToken;
    public string $error = '';
    public int $insert_id = 0;
    public int $affected_rows = 0;

    public function __construct(string $accountId, string $databaseId, string $apiToken) {
        $this->accountId = $accountId;
        $this->databaseId = $databaseId;
        $this->apiToken = $apiToken;
    }

    public function real_escape_string(string $str): string {
        return str_replace("'", "''", $str);
    }

    private function translateSql(string $sql): string {
        // Translate MySQL unix_timestamp(col) -> SQLite strftime('%s', col)
        $sql = preg_replace('/\bunix_timestamp\s*\(([^)]+)\)/i', "CAST(strftime('%s', $1) AS INTEGER)", $sql);
        // Translate MySQL \' escape sequences to SQLite '' inside string literals
        $sql = str_replace("\\'", "''", $sql);
        return $sql;
    }

    public function query(string $sql) {
        $this->error = '';
        $this->insert_id = 0;
        $this->affected_rows = 0;

        if (empty($this->accountId) || empty($this->databaseId) || empty($this->apiToken)) {
            $this->error = 'Cloudflare D1 credentials are not configured (CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN).';
            return false;
        }

        $sql = $this->translateSql($sql);
        $url = "https://api.cloudflare.com/client/v4/accounts/{$this->accountId}/d1/database/{$this->databaseId}/query";

        $ch = curl_init($url);
        curl_setopt_array($ch, [
            CURLOPT_RETURNTRANSFER => true,
            CURLOPT_POST => true,
            CURLOPT_HTTPHEADER => [
                'Authorization: Bearer ' . $this->apiToken,
                'Content-Type: application/json',
            ],
            CURLOPT_POSTFIELDS => json_encode(['sql' => $sql]),
            CURLOPT_TIMEOUT => 30,
        ]);

        $raw = curl_exec($ch);
        $curlErr = curl_error($ch);
        $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
        curl_close($ch);

        if ($raw === false || !empty($curlErr)) {
            $this->error = 'D1 request failed: ' . $curlErr;
            return false;
        }

        $data = json_decode($raw, true);
        if (!is_array($data) || empty($data['success'])) {
            $msg = $data['errors'][0]['message'] ?? ("HTTP {$httpCode}: " . $raw);
            $this->error = 'D1 query error: ' . $msg;
            return false;
        }

        $first = $data['result'][0] ?? [];
        if (empty($first['success'])) {
            $this->error = 'D1 statement failed.';
            return false;
        }

        $meta = $first['meta'] ?? [];
        $this->insert_id = (int)($meta['last_row_id'] ?? 0);
        $this->affected_rows = (int)($meta['changes'] ?? 0);

        $trimmed = ltrim($sql);
        if (preg_match('/^(SELECT|PRAGMA|WITH|EXPLAIN)\b/i', $trimmed)) {
            return new D1Result($first['results'] ?? []);
        }

        return true;
    }

    public function close(): bool {
        return true;
    }
}

class DBConnection {
    public $conn;

    public function __construct() {
        if (!isset($this->conn)) {
            $this->conn = new D1Client(CF_ACCOUNT_ID, CF_D1_DATABASE_ID, CF_API_TOKEN);
            if (empty(CF_ACCOUNT_ID) || empty(CF_D1_DATABASE_ID) || empty(CF_API_TOKEN)) {
                echo 'Cannot connect to Cloudflare D1: missing CF_ACCOUNT_ID, CF_D1_DATABASE_ID, or CF_API_TOKEN';
                exit;
            }
        }
    }

    public function __destruct() {
        if (isset($this->conn)) {
            $this->conn->close();
        }
    }
}
?>
