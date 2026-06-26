<?php
ini_set('display_errors', 1);
ini_set('display_startup_errors', 1);
error_reporting(E_ALL);

require_once 'config.php';

$email = 'bot12345@gmail.com';
$password = '123456';

try {
    $pdo = getMysqlConnection();
    echo "MySQL connection successful!\n";
    
    echo "Selecting user...\n";
    $stmt = $pdo->prepare(
        'SELECT id, fullname, email, password_hash FROM users WHERE email = :email LIMIT 1'
    );
    $stmt->execute([':email' => $email]);
    $user = $stmt->fetch();
    if ($user) {
        echo "User found: id = " . $user['id'] . ", hash = " . $user['password_hash'] . "\n";
        
        echo "Verifying password...\n";
        if (password_verify($password, $user['password_hash'])) {
            echo "Password verification successful!\n";
            
            echo "Updating last login...\n";
            $updateStmt = $pdo->prepare(
                'UPDATE users SET last_login = NOW() WHERE id = :id'
            );
            $updateStmt->execute([':id' => $user['id']]);
            echo "Last login updated successfully!\n";
        } else {
            echo "Password verification FAILED!\n";
        }
    } else {
        echo "User NOT found!\n";
    }
} catch (PDOException $e) {
    echo "PDOException: " . $e->getMessage() . "\n";
} catch (Exception $e) {
    echo "Exception: " . $e->getMessage() . "\n";
}
