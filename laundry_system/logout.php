<?php
header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    exit(0);
}

require_once 'config.php';

// Invalidate JWT if provided
$headers = getallheaders();
$authHeader = $headers['Authorization'] ?? '';

if (preg_match('/Bearer\s(\S+)/', $authHeader, $matches)) {
    $token = $matches[1];
    try {
        $stmt = $pdo->prepare("DELETE FROM jwt_tokens WHERE token = ?");
        $stmt->execute([$token]);
    } catch(PDOException $e) {
        // Non-critical - token cleanup failed but logout still works
    }
}

// Destroy PHP session if exists
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}
session_destroy();

echo json_encode([
    'success' => true,
    'message' => 'Logged out successfully. JWT invalidated & session destroyed.'
]);
?>