<?php
/**
 * profile.php
 * GET  → fetch user profile from MongoDB (auth via Redis session).
 * POST → update user profile in MongoDB (auth via Redis session).
 *
 * Auth flow:
 *  1. Client sends X-Session-Token and X-User-Id headers.
 *  2. validateSession() checks Redis: session:<user_id> == token.
 *  3. Only if valid is the request processed.
 */

require_once 'config.php';

$method = $_SERVER['REQUEST_METHOD'];

// ── Auth guard ─────────────────────────────────────────
$userId = validateSession();
if (!$userId) {
    jsonResponse(['success' => false, 'auth_error' => true, 'message' => 'Session expired. Please log in again.'], 401);
}

// ── GET: fetch profile ─────────────────────────────────
if ($method === 'GET') {
    try {
        $collection = getMongoCollection('profiles');

        $profile = $collection->findOne(['user_id' => $userId]);

        if (!$profile) {
            jsonResponse(['success' => false, 'message' => 'Profile not found.'], 404);
        }

        // Convert MongoDB document to plain array
        jsonResponse([
            'success' => true,
            'profile' => [
                'user_id'  => (string) $profile['user_id'],
                'fullname' => $profile['fullname'] ?? null,
                'email'    => $profile['email']    ?? null,
                'age'      => $profile['age']      ?? null,
                'dob'      => $profile['dob']      ?? null,
                'contact'  => $profile['contact']  ?? null,
                'gender'   => $profile['gender']   ?? null,
                'city'     => $profile['city']     ?? null,
                'bio'      => $profile['bio']      ?? null,
            ]
        ]);

    } catch (Exception $e) {
        error_log('Profile GET error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Could not fetch profile.'], 500);
    }
}

// ── POST: update profile ───────────────────────────────
if ($method === 'POST') {
    $data = getJsonBody();

    // Sanitise inputs
    $fullname = trim($data['fullname'] ?? '');
    $dob      = trim($data['dob']      ?? '');
    $age      = isset($data['age']) && $data['age'] !== '' ? (int) $data['age'] : null;
    $contact  = trim($data['contact']  ?? '');
    $gender   = trim($data['gender']   ?? '');
    $city     = trim($data['city']     ?? '');
    $bio      = trim($data['bio']      ?? '');

    if (empty($fullname)) {
        jsonResponse(['success' => false, 'message' => 'Full name is required.'], 400);
    }

    try {
        $collection = getMongoCollection('profiles');

        $updateResult = $collection->updateOne(
            ['user_id' => $userId],
            ['$set' => [
                'fullname'   => $fullname,
                'dob'        => $dob      ?: null,
                'age'        => $age,
                'contact'    => $contact  ?: null,
                'gender'     => $gender   ?: null,
                'city'       => $city     ?: null,
                'bio'        => $bio      ?: null,
                'updated_at' => new MongoDB\BSON\UTCDateTime(),
            ]],
            ['upsert' => true]
        );

        // Also update fullname in MySQL for consistency — PREPARED STATEMENT
        $pdo  = getMysqlConnection();
        $stmt = $pdo->prepare('UPDATE users SET fullname = :fullname WHERE id = :id');
        $stmt->execute([':fullname' => $fullname, ':id' => $userId]);

        jsonResponse([
            'success' => true,
            'message' => 'Profile updated successfully.',
        ]);

    } catch (Exception $e) {
        error_log('Profile POST error: ' . $e->getMessage());
        jsonResponse(['success' => false, 'message' => 'Could not update profile.'], 500);
    }
}

// ── Fallback ───────────────────────────────────────────
jsonResponse(['success' => false, 'message' => 'Method not allowed.'], 405);