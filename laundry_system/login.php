<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

require_once 'config.php';

if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $data = json_decode(file_get_contents('php://input'), true);
    $email = trim($data['email'] ?? '');
    $password = $data['password'] ?? '';
    
    if (empty($email) || empty($password)) {
        echo json_encode(['success' => false, 'message' => 'Please enter both email and password']);
        exit;
    }
    
    try {
        $stmt = $pdo->prepare("SELECT * FROM users WHERE email = ?");
        $stmt->execute([$email]);
        $user = $stmt->fetch();
        
        if (!$user) {
            echo json_encode(['success' => false, 'message' => 'Invalid email or password']);
            exit;
        }
        
        // Check lockout
        if ($user['lockout_time'] && $user['lockout_time'] > date('Y-m-d H:i:s')) {
            $remaining = strtotime($user['lockout_time']) - time();
            $minutes = ceil($remaining / 60);
            echo json_encode([
                'success' => false, 
                'message' => "Account locked. Try again in {$minutes} minutes",
                'locked' => true,
                'remaining_minutes' => $minutes
            ]);
            exit;
        }
        
        if (password_verify($password, $user['password'])) {
            // Reset login attempts and lockout
            $stmt = $pdo->prepare("UPDATE users SET login_attempts = 0, lockout_time = NULL WHERE id = ?");
            $stmt->execute([$user['id']]);
            
            // Generate JWT
            $jwt = generateJWT($user['id'], $user['role'], $user['email']);
            
            // Store JWT in database
            $stmt = $pdo->prepare("INSERT INTO jwt_tokens (user_id, token, expires_at) VALUES (?, ?, DATE_ADD(NOW(), INTERVAL 24 HOUR)) ON DUPLICATE KEY UPDATE expires_at = DATE_ADD(NOW(), INTERVAL 24 HOUR)");
            $stmt->execute([$user['id'], $jwt]);
            
            echo json_encode([
                'success' => true,
                'message' => 'Login successful!',
                'user' => [
                    'firstName' => $user['first_name'],
                    'lastName' => $user['last_name'],
                    'email' => $user['email'],
                    'role' => $user['role']
                ],
                'token' => $jwt
            ]);
        } else {
            // Increment login attempts
            $attempts = $user['login_attempts'] + 1;
            $lockout_time = null;
            
            if ($attempts >= 5) {
                $lockout_time = date('Y-m-d H:i:s', time() + 300); // 5 minutes
            }
            
            $stmt = $pdo->prepare("UPDATE users SET login_attempts = ?, lockout_time = ? WHERE id = ?");
            $stmt->execute([$attempts, $lockout_time, $user['id']]);
            
            echo json_encode([
                'success' => false,
                'message' => $attempts < 5 ? "Invalid credentials. {$attempts}/5 attempts used" : "Account locked for 5 minutes",
                'attempts' => $attempts,
                'max_attempts' => 5,
                'locked' => $attempts >= 5
            ]);
        }
        
    } catch(PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
} else {
    echo json_encode(['success' => false, 'message' => 'Invalid request method']);
}
?>