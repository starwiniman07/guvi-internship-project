<?php
/**
 * config.php
 * Central configuration & connection factory.
 * Provides: MySQL (PDO), MongoDB, Redis.
 */

if (file_exists(__DIR__ . '/../../vendor/autoload.php')) {
    require_once __DIR__ . '/../../vendor/autoload.php';
} else {
    require_once __DIR__ . '/../vendor/autoload.php';
}

if (!class_exists('Redis')) {
    class Redis {
        private $socket;
        
        public function connect($host, $port, $timeout = 0.0) {
            $this->socket = @fsockopen($host, $port, $errno, $errstr, 2.0);
            if (!$this->socket) {
                throw new Exception("Could not connect to Redis: $errstr");
            }
            return true;
        }
        
        public function auth($password) {
            $this->executeCommand(['AUTH', $password]);
            return true;
        }
        
        public function get($key) {
            return $this->executeCommand(['GET', $key]);
        }
        
        public function setEx($key, $ttl, $value) {
            $this->executeCommand(['SETEX', $key, (string)$ttl, $value]);
            return true;
        }
        
        public function del($key) {
            return $this->executeCommand(['DEL', $key]);
        }
        
        private function executeCommand(array $args) {
            if (!$this->socket) {
                throw new Exception("Redis socket not connected");
            }
            
            $cmd = '*' . count($args) . "\r\n";
            foreach ($args as $arg) {
                $cmd .= '$' . strlen($arg) . "\r\n" . $arg . "\r\n";
            }
            
            fwrite($this->socket, $cmd);
            return $this->readResponse();
        }
        
        private function readResponse() {
            $line = fgets($this->socket);
            if ($line === false) {
                throw new Exception("Error reading from Redis socket");
            }
            $type = $line[0];
            $value = substr($line, 1, -2);
            
            switch ($type) {
                case '-':
                    throw new Exception("Redis error: " . $value);
                case '+':
                    return $value;
                case ':':
                    return (int)$value;
                case '$':
                    $length = (int)$value;
                    if ($length === -1) {
                        return false;
                    }
                    $data = '';
                    while (strlen($data) < $length) {
                        $chunk = fread($this->socket, $length - strlen($data));
                        if ($chunk === false) {
                            throw new Exception("Error reading bulk string from Redis socket");
                        }
                        $data .= $chunk;
                    }
                    fread($this->socket, 2);
                    return $data;
                case '*':
                    $count = (int)$value;
                    if ($count === -1) {
                        return null;
                    }
                    $list = [];
                    for ($i = 0; $i < $count; $i++) {
                        $list[] = $this->readResponse();
                    }
                    return $list;
                default:
                    throw new Exception("Unknown RESP type: " . $type);
            }
        }
        
        public function __destruct() {
            if ($this->socket) {
                fclose($this->socket);
            }
        }
    }
}

// ── MySQL ─────────────────────────────────────────
define('MYSQL_HOST', 'localhost');
define('MYSQL_PORT', '3306');
define('MYSQL_DB',   'guvi_app');
define('MYSQL_USER', 'root');
define('MYSQL_PASS', '');

// ── MongoDB ───────────────────────────────────────
define('MONGO_URI','mongodb://127.0.0.1:27017');
define('MONGO_DB',  'guvi_profiles');

// ── Redis ─────────────────────────────────────────
define('REDIS_HOST',   '127.0.0.1');
define('REDIS_PORT',   6379);
define('REDIS_PASS',   '');                    // empty = no auth
define('SESSION_TTL',  86400);                 // 24 hours in seconds

// ── CORS & JSON headers ───────────────────────────
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, X-Session-Token, X-User-Id');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit;
}

// ── MySQL PDO ─────────────────────────────────────
function getMysqlConnection(): PDO {
    static $pdo = null;
    if ($pdo === null) {
        $dsn = sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            MYSQL_HOST, MYSQL_PORT, MYSQL_DB
        );
        $options = [
            PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES   => false,  // true prepared statements
        ];
        $pdo = new PDO($dsn, MYSQL_USER, MYSQL_PASS, $options);
    }
    return $pdo;
}
// ── MongoDB ───────────────────────────────────────
function getMongoCollection(string $collectionName): MongoDB\Collection {
    static $client = null;
    if ($client === null) {
        $client = new MongoDB\Client(MONGO_URI);
    }
    return $client->selectCollection(MONGO_DB, $collectionName);
}

// ── Redis ─────────────────────────────────────────
function getRedis(): Redis {
    static $redis = null;
    if ($redis === null) {
        $redis = new Redis();
        $redis->connect(REDIS_HOST, REDIS_PORT);
        if (REDIS_PASS !== '') {
            $redis->auth(REDIS_PASS);
        }
    }
    return $redis;
}

// ── Helpers ───────────────────────────────────────

/**
 * Read raw JSON body and return as associative array.
 */
function getJsonBody(): array {
    $raw = file_get_contents('php://input');
    return json_decode($raw, true) ?? [];
}

/**
 * Validate a session token: check localStorage-sent token against Redis.
 * Returns user_id string on success, null on failure.
 */
function validateSession(): ?string {
    $token  = $_SERVER['HTTP_X_SESSION_TOKEN'] ?? '';
    $userId = $_SERVER['HTTP_X_USER_ID']       ?? '';

    if (empty($token) || empty($userId)) return null;

    $redis       = getRedis();
    $storedToken = $redis->get('session:' . $userId);

    return ($storedToken && hash_equals($storedToken, $token)) ? $userId : null;
}

/**
 * Send a JSON response and exit.
 */
function jsonResponse(array $data, int $statusCode = 200): void {
    http_response_code($statusCode);
    echo json_encode($data);
    exit;
}