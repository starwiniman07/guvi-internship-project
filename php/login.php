<?php
/**
 * login.php
 * Handles login (POST) and logout (DELETE).
 *
 * POST  → validates credentials from MySQL,
 *          generates a session token,
 *          stores it in Redis (key: session:<user_id>),
 *          returns token + user meta to the client.
 *
 * DELETE → invalidates Redis session (logout).
 */

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── LOGOUT (DELETE) ────────────────────────────────────
if ($method === 'DELETE') {
    $userId = validateSession();
    if ($userId) {
        $redis = getRedis();
        $redis->del('session:' . $userId);
    }
    jsonResponse(['success' => true, 'message' => 'Logged out successfully.']);
}

// ── LOGIN (POST) ───────────────────────────────────────
if ($method !== 'POST') {
    jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);
}

$data = getJsonBody();

$email    = trim($data['email']    ?? '');
$password = $data['password']      ?? '';

// Server-side validation
if (empty($email) || empty($password)) {
    jsonResponse(['success' => false, 'message' => 'Email and password are required.'], 400);
}

if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
    jsonResponse(['success' => false, 'message' => 'Invalid email address.'], 400);
}

try {
    $pdo = getMysqlConnection();

    // Fetch user by email — PREPARED STATEMENT
    $stmt = $pdo->prepare(
        'SELECT id, fullname, email, password_hash FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();

    // Constant-time verification to prevent timing attacks
    if (!$user || !password_verify($password, $user['password_hash'])) {
        // Use the same error message for both "not found" and "wrong password"
        jsonResponse(['success' => false, 'message' => 'Invalid email or password.'], 401);
    }

    // ── Generate cryptographically secure session token ──
    $token  = bin2hex(random_bytes(32)); // 64-char hex string
    $userId = (string) $user['id'];

    // ── Store in Redis: session:<user_id> = <token>, TTL = 24h ──
    $redis = getRedis();
    $redis->setEx('session:' . $userId, SESSION_TTL, $token);

    // ── Update last_login in MySQL — PREPARED STATEMENT ──
    $updateStmt = $pdo->prepare(
        'UPDATE users SET last_login = NOW() WHERE id = :id'
    );
    $updateStmt->execute([':id' => $userId]);

    jsonResponse([
        'success'  => true,
        'token'    => $token,
        'user_id'  => $userId,
        'fullname' => $user['fullname'],
        'email'    => $user['email'],
        'message'  => 'Login successful.',
    ]);

} catch (PDOException $e) {
    error_log('Login PDO error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'Database error. Please try again.'], 500);
} catch (Exception $e) {
    error_log('Login error: ' . $e->getMessage());
    jsonResponse(['success' => false, 'message' => 'An unexpected error occurred.'], 500);
}