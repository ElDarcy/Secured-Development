<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');
header('Access-Control-Allow-Credentials: true');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    echo json_encode(['success' => false, 'message' => 'POST only']);
    exit;
}

$data = json_decode(file_get_contents('php://input'), true) ?: [];

$firstName = trim($data['firstName'] ?? '');
$lastName = trim($data['lastName'] ?? '');
$email = trim(strtolower($data['email'] ?? ''));
$password = $data['password'] ?? '';
$confirmPassword = $data['confirmPassword'] ?? '';
$contact = trim($data['contact'] ?? '');
$address = trim($data['address'] ?? '');

// VALIDATION
$errors = [];
if (empty($firstName)) $errors[] = 'First name required';
if (empty($lastName)) $errors[] = 'Last name required';
if (empty($email) || !filter_var($email, FILTER_VALIDATE_EMAIL)) $errors[] = 'Valid email required';
if (strlen($password) < 8) $errors[] = 'Password 8+ chars';
if ($password !== $confirmPassword) $errors[] = 'Passwords mismatch';
if (empty($contact)) $errors[] = 'Contact required';

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => implode(' | ', $errors)]);
    exit;
}

try {
    $pdo->beginTransaction(); // ← TRANSACTION FIX!
    
    // Check email (case-insensitive)
    $stmt = $pdo->prepare("SELECT id FROM users WHERE LOWER(email) = LOWER(?)");
    $stmt->execute([$email]);
    
    if ($stmt->rowCount() > 0) {
        $pdo->rollBack();
        echo json_encode(['success' => false, 'message' => 'Email already registered']);
        exit;
    }
    
    // Create user
    $hashedPassword = password_hash($password, PASSWORD_DEFAULT);
    $stmt = $pdo->prepare("
        INSERT INTO users (first_name, last_name, email, password, contact, address, role) 
        VALUES (?, ?, LOWER(?), ?, ?, ?, 'user')
    ");
    $stmt->execute([$firstName, $lastName, $email, $hashedPassword, $contact, $address]);
    
    $userId = $pdo->lastInsertId();
    
    // Get created user
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$userId]);
    $user = $stmt->fetch();
    
    if (!$user) {
        $pdo->rollBack();
        throw new Exception('User not found after creation');
    }
    
    // Generate & store JWT
    $jwt = generateJWT($user['id'], $user['role'], $user['email']);
    $stmt = $pdo->prepare("
        INSERT INTO jwt_tokens (user_id, token, expires_at) 
        VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR))
    ");
    $stmt->execute([$user['id'], $jwt]);
    
    $pdo->commit(); // ← COMMIT SUCCESS!
    
    echo json_encode([
        'success' => true,
        'message' => 'Account created successfully! Welcome aboard! 🎉',
        'user' => [
            'firstName' => $user['first_name'],
            'lastName' => $user['last_name'],
            'email' => $user['email'],
            'role' => $user['role']
        ],
        'token' => $jwt
    ]);
    
} catch (Exception $e) {
    $pdo->rollBack();
    http_response_code(500);
    echo json_encode([
        'success' => false,
        'message' => 'Registration failed: ' . $e->getMessage()
    ]);
}
?>