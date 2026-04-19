<?php
/**
 * StockVault - Database Configuration
 * 
 * Setup your MySQL database and update the credentials below.
 */

// Database credentials
define('DB_HOST', 'localhost');
define('DB_NAME', 'stockvault_db');
define('DB_USER', 'root');
define('DB_PASS', '');

// Application settings
define('APP_SECRET', 'your-secret-key-change-this');
define('SESSION_LIFETIME', 3600); // 1 hour

// CORS headers for API requests
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

/**
 * Database Connection Class
 */
class Database {
    private static $instance = null;
    private $connection;

    private function __construct() {
        try {
            $dsn = "mysql:host=" . DB_HOST . ";dbname=" . DB_NAME . ";charset=utf8mb4";
            $options = [
                PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                PDO::ATTR_EMULATE_PREPARES => false,
            ];
            $this->connection = new PDO($dsn, DB_USER, DB_PASS, $options);
        } catch (PDOException $e) {
            http_response_code(500);
            echo json_encode(['success' => false, 'message' => 'Database connection failed']);
            exit();
        }
    }

    public static function getInstance() {
        if (self::$instance === null) {
            self::$instance = new self();
        }
        return self::$instance;
    }

    public function getConnection() {
        return $this->connection;
    }
}

/**
 * Start secure session
 */
function startSession() {
    if (session_status() === PHP_SESSION_NONE) {
        ini_set('session.cookie_httponly', 1);
        ini_set('session.cookie_secure', 1);
        ini_set('session.use_strict_mode', 1);
        session_start();
    }
}

/**
 * Validate and sanitize input
 */
function sanitize($data) {
    return htmlspecialchars(strip_tags(trim($data)));
}

/**
 * Generate JWT-like token (simplified)
 */
function generateToken($userId) {
    $payload = [
        'user_id' => $userId,
        'exp' => time() + SESSION_LIFETIME,
        'iat' => time(),
    ];
    $base64 = base64_encode(json_encode($payload));
    $signature = hash_hmac('sha256', $base64, APP_SECRET);
    return $base64 . '.' . $signature;
}

/**
 * Verify token
 */
function verifyToken($token) {
    $parts = explode('.', $token);
    if (count($parts) !== 2) return false;
    
    $signature = hash_hmac('sha256', $parts[0], APP_SECRET);
    if ($signature !== $parts[1]) return false;
    
    $payload = json_decode(base64_decode($parts[0]), true);
    if (!$payload || $payload['exp'] < time()) return false;
    
    return $payload;
}

/**
 * Get authenticated user from request
 */
function getAuthenticatedUser() {
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? $headers['authorization'] ?? '';
    
    if (!$authHeader || !preg_match('/Bearer\s+(.*)$/i', $authHeader, $matches)) {
        return null;
    }
    
    $payload = verifyToken($matches[1]);
    return $payload ? $payload['user_id'] : null;
}

/**
 * Send JSON response
 */
function jsonResponse($data, $statusCode = 200) {
    http_response_code($statusCode);
    echo json_encode($data);
    exit();
}