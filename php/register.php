<?php
/**
 * register.php
 * Registers a new user.
 * - Stores credentials in MySQL using Prepared Statements.
 * - Only POST method is accepted.
 */

require_once 'config.php';

// Only allow POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data = getJsonBody();

// ── Input extraction & basic sanitisation ──────────────
$fullname = trim($data['fullname'] ?? '');
$email    = trim($data['email']    ?? '');
$password = $data['password']      ?? '';

// ── Server-side validation ─────────────────────────────
if (empty($fullname) || empty($email) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'All fields are required.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email address.'], 400);
}

if (strlen($password) < 6) {
    jsonResponse(['success' => false, 'message' => 'Password must be at least 6 characters.'], 400);
}

// ── MySQL operations ───────────────────────────────────
try {
    $pdo = getMysqlConnection();

    // Check if email already exists — PREPARED STATEMENT
    $checkStmt = $pdo->prepare(
        'SELECT id FROM users WHERE email = :email LIMIT 1'
    );
    $checkStmt->execute([':email' => $email]);

    if ($checkStmt->fetch()) {
        jsonResponse(['success' => false, 'message' => 'An account with this email already exists.'], 409);
    }

    // Hash password
    $passwordHash = password_hash($password, PASSWORD_BCRYPT);

    // Insert new user — PREPARED STATEMENT
    $insertStmt = $pdo->prepare(
        'INSERT INTO users (fullname, email, password_hash, created_at)
         VALUES (:fullname, :email, :password_hash, NOW())'
    );
    $insertStmt->execute([
        ':fullname'      => $fullname,
        ':email'         => $email,
        ':password_hash' => $passwordHash,
    ]);

    $newUserId = $pdo->lastInsertId();

    // ── Create an empty MongoDB profile document ───────
    $profilesCollection = getMongoCollection('profiles');
    $profilesCollection->insertOne([
        'user_id'    => (string) $newUserId,
        'fullname'   => $fullname,
        'email'      => $email,
        'age'        => null,
        'dob'        => null,
        'contact'    => null,
        'gender'     => null,
        'city'       => null,
        'bio'        => null,
        'created_at' => new MongoDB\BSON\UTCDateTime(),
        'updated_at' => new MongoDB\BSON\UTCDateTime(),
    ]);

    jsonResponse([
        'success' => true,
        'message' => 'Registration successful! You can now log in.',
    ], 201);

} catch (PDOException $e) {
    // Log internally — never expose raw DB errors
    error_log('Register PDO error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error. Please try again.'], 500);
} catch (Exception $e) {
    error_log('Register error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An unexpected error occurred.'], 500);
}