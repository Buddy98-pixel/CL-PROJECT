<?php
/**
 * StockVault - User Registration API
 * POST /php/register.php
 * 
 * Request body: { "name": "...", "email": "...", "password": "..." }
 * Response: { "success": true, "message": "..." }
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

// Validate inputs
$name = sanitize($input['name'] ?? '');
$email = sanitize($input['email'] ?? '');
$password = $input['password'] ?? '';
$confirmPassword = $input['confirmPassword'] ?? $password;

// Validation
$errors = [];

if (empty($name) || strlen($name) < 2) {
    $errors[] = 'Name must be at least 2 characters';
}

if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    $errors[] = 'Please provide a valid email address';
}

if (empty($password) || strlen($password) < 8) {
    $errors[] = 'Password must be at least 8 characters';
}

if ($password !== $confirmPassword) {
    $errors[] = 'Passwords do not match';
}

// Check password strength
if (!preg_match('/[A-Z]/', $password) || !preg_match('/[0-9]/', $password)) {
    $errors[] = 'Password must contain at least one uppercase letter and one number';
}

if (!empty($errors)) {
    jsonResponse(['success' => false, 'message' => implode('. ', $errors)], 400);
}

try {
    $db = Database::getInstance()->getConnection();

    // Check if email already exists
    $stmt = $db->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->execute([$email]);
    
    if ($stmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'Email address is already registered'], 409);
    }

    // Hash password securely
    $hashedPassword = password_hash($password, PASSWORD_BCRYPT, ['cost' => 12]);

    // Generate unique ID
    $userId = uniqid('sv_', true);

    // Insert new user
    $stmt = $db->prepare("
        INSERT INTO users (id, name, email, password, created_at) 
        VALUES (?, ?, ?, ?, NOW())
    ");
    $stmt->execute([$userId, $name, $email, $hashedPassword]);

    // Create default portfolio for user
    $stmt = $db->prepare("
        INSERT INTO portfolios (user_id, name, cash_balance, created_at) 
        VALUES (?, 'Main Portfolio', 100000.00, NOW())
    ");
    $stmt->execute([$userId]);

    jsonResponse([
        'success' => true, 
        'message' => 'Account created successfully! Please sign in.'
    ], 201);

} catch (PDOException $e) {
    error_log("Registration error: " . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An error occurred. Please try again.'], 500);
}
