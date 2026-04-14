<?php
$host = 'localhost';
$dbname = 'laundry_db';
$username = 'root';
$password = ''; // Change if you have MySQL password

try {
    $pdo = new PDO("mysql:host=$host;dbname=$dbname;charset=utf8mb4", $username, $password, [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ]);
} catch(PDOException $e) {
    die("❌ Database Connection Failed: " . $e->getMessage());
}

// JWT SECRET - CHANGE THIS FOR PRODUCTION!!!
$jwt_secret = 'laundry-thia-nicole-super-secret-jwt-key-2024-xYzK9pM2vR7qW3!@#production-only';

/**
 * JWT GENERATE FUNCTION
 */
function generateJWT($user_id, $role, $email) {
    global $jwt_secret;
    
    $header = json_encode(['typ' => 'JWT', 'alg' => 'HS256']);
    $payload = json_encode([
        'user_id' => (int)$user_id,
        'role' => $role,
        'email' => $email,
        'iat' => time(),
        'exp' => time() + (60 * 60 * 24) // 24 hours
    ]);
    
    $header_encoded = base64url_encode($header);
    $payload_encoded = base64url_encode($payload);
    
    $signature = hash_hmac('sha256', 
        $header_encoded . '.' . $payload_encoded, 
        $jwt_secret, 
        true
    );
    
    return $header_encoded . '.' . $payload_encoded . '.' . base64url_encode($signature);
}

/**
 * JWT VERIFY FUNCTION
 */
function verifyJWT($token) {
    global $pdo, $jwt_secret;
    
    try {
        $parts = explode('.', $token);
        if (count($parts) !== 3) return false;
        
        [$header_encoded, $payload_encoded, $signature_encoded] = $parts;
        
        $signature = base64url_decode($signature_encoded);
        $expected_signature = hash_hmac('sha256', 
            $header_encoded . '.' . $payload_encoded, 
            $jwt_secret, 
            true
        );
        
        if (!hash_equals($signature, $expected_signature)) {
            return false;
        }
        
        $payload = json_decode(base64url_decode($payload_encoded), true);
        if (!$payload || $payload['exp'] < time()) {
            return false;
        }
        
        // Verify token exists in database
        $stmt = $pdo->prepare("SELECT user_id FROM jwt_tokens WHERE token = ? AND expires_at > NOW()");
        $stmt->execute([$token]);
        if ($stmt->rowCount() === 0) {
            return false;
        }
        
        return $payload;
        
    } catch (Exception $e) {
        return false;
    }
}

function base64url_encode($data) {
    return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
}

function base64url_decode($data) {
    return base64_decode(str_pad(strtr($data, '-_', '+/'), 
        strlen($data) % 4, '=', STR_PAD_RIGHT));
}

/**
 * HELPER: Get current user from JWT
 */
function getCurrentUser() {
    global $pdo;
    $headers = getallheaders();
    $authHeader = $headers['Authorization'] ?? '';
    
    if (!preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
        return false;
    }
    
    $payload = verifyJWT($matches[1]);
    if (!$payload) return false;
    
    $stmt = $pdo->prepare("SELECT * FROM users WHERE id = ?");
    $stmt->execute([$payload['user_id']]);
    return $stmt->fetch();
}


?>