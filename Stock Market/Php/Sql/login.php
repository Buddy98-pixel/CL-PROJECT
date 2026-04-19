<?php
/**
 * StockVault - User Login API
 * POST /php/login.php
 * 
 * Request body: { "email": "...", "password": "..." }
 * Response: { "success": true, "token": "...", "user": {...} }
 */

require_once 'config.php';

// Only allow POST requests
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed'], 405);
}

// Get request body
$input = json_decode(file_get_contents('php://input'), true);

if (!$input) {
    jsonResponse(['success' => false, 'message' => 'Invalid request body'], 400);
}

$email = sanitize($input['email'] ?? '');
$password = $input['password'] ?? '';

// Validate inputs
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Please provide a valid email address'], 400);
}

if (empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Password is required'], 400);
}

try {
    $db = Database::getInstance()->getConnection();

    // Find user by email
    $stmt = $db->prepare("SELECT id, name, email, password, created_at FROM users WHERE email = ?");
    $stmt->execute([$email]);
    $user = $stmt->fetch();

    if (!$user || !password_verify($password, $user['password'])) {
        // Add delay to prevent brute force
        sleep(1);
        jsonResponse(['success' => false, 'message' => 'Invalid email or password'], 401);
    }

    // Generate token
    $token = generateToken($user['id']);

    // Update last login
    $stmt = $db->prepare("UPDATE users SET last_login = NOW() WHERE id = ?");
    $stmt->execute([$user['id']]);

    // Return user data (without password)
    unset($user['password']);

    jsonResponse([
        'success' => true,
        'message' => 'Login successful',
        'token' => $token,
        'user' => [
            'id' => $user['id'],
            'name' => $user['name'],
            'email' => $user['email'],
            'createdAt' => $user['created_at'],
        ]
    ]);

} catch (PDOException $e) {
    error_log("Login error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}