<?php
// Enable error reporting for debugging (remove in production)
error_reporting(E_ALL);
ini_set('display_errors', 0);

// Set content type to JSON
header('Content-Type: application/json');

// Check if request is POST
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['success' => false, 'message' => 'Method not allowed']);
    exit;
}

// Get form data
$fullName = sanitizeInput($_POST['fullName'] ?? '');
$phone = sanitizeInput($_POST['phone'] ?? '');
$company = sanitizeInput($_POST['company'] ?? '');
$email = sanitizeInput($_POST['email'] ?? '');
$orderDetails = sanitizeInput($_POST['orderDetails'] ?? '');

// Validate required fields
$errors = [];
if (empty($fullName)) $errors[] = 'Full Name is required';
if (empty($phone)) $errors[] = 'Phone Number is required';
if (empty($orderDetails)) $errors[] = 'Order Details are required';

if (!empty($errors)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'errors' => $errors]);
    exit;
}

// Validate email if provided
if (!empty($email) && !filter_var($email, FILTER_VALIDATE_EMAIL)) {
    http_response_code(400);
    echo json_encode(['success' => false, 'message' => 'Invalid email address']);
    exit;
}

try {
    // Handle file upload if present
    $filePath = null;
    $fileName = null;
    if (!empty($_FILES['file']['name'])) {
        $filePath = handleFileUpload($_FILES['file']);
        if ($filePath) {
            $fileName = basename($filePath);
        }
    }
    
    // Send to Telegram
    $telegramSuccess = sendToTelegram($fullName, $phone, $company, $email, $orderDetails, $filePath);
    
    if ($telegramSuccess) {
        // Optional: Save to database or file for record keeping
        logRequest($fullName, $phone, $company, $email, $orderDetails, $fileName);
        
        http_response_code(200);
        echo json_encode(['success' => true, 'message' => 'Request sent successfully']);
    } else {
        http_response_code(500);
        echo json_encode(['success' => false, 'message' => 'Failed to send request']);
    }
} catch (Exception $e) {
    error_log('Error in process_request.php: ' . $e->getMessage());
    http_response_code(500);
    echo json_encode(['success' => false, 'message' => 'An error occurred: ' . $e->getMessage()]);
}

/**
 * Handle file upload
 */
function handleFileUpload($file) {
    $uploadDir = __DIR__ . '/uploads/';
    
    // Create uploads directory if it doesn't exist
    if (!is_dir($uploadDir)) {
        mkdir($uploadDir, 0755, true);
    }
    
    // Validate file
    $maxSize = 5 * 1024 * 1024 * 1024; // 5GB
    if ($file['size'] > $maxSize) {
        error_log('File too large: ' . $file['size']);
        return false;
    }
    
    // Generate unique filename
    $fileName = time() . '_' . preg_replace('/[^a-zA-Z0-9._-]/', '', $file['name']);
    $filePath = $uploadDir . $fileName;
    
    // Move uploaded file
    if (move_uploaded_file($file['tmp_name'], $filePath)) {
        return $filePath;
    }
    
    error_log('Failed to move uploaded file');
    return false;
}

/**
 * Send message to Telegram
 */
function sendToTelegram($fullName, $phone, $company, $email, $orderDetails, $filePath = null) {
    // ⚠️ IMPORTANT: Replace these with your actual values
    $botToken = 'YOUR_BOT_TOKEN'; // Get from @BotFather
    $chatId = 'YOUR_CHAT_ID';     // Get from @userinfobot
    
    // Check if tokens are set
    if ($botToken === '8588405928:AAF3cVsS0NaP3tBZSzuIljjAP6lGI0iS9OE' || $chatId === '5996026381') {
        error_log('Telegram credentials not configured');
        return false;
    }
    
    // Build message
    $message = "📋 <b>New Order Request from Dhakabora Website</b>\n\n";
    $message .= "<b>👤 Full Name:</b> " . $fullName . "\n";
    $message .= "<b>📱 Phone:</b> " . $phone . "\n";
    
    if (!empty($company)) {
        $message .= "<b>🏢 Company:</b> " . $company . "\n";
    }
    
    if (!empty($email)) {
        $message .= "<b>📧 Email:</b> " . $email . "\n";
    }
    
    $message .= "<b>📝 Order Details:</b>\n" . $orderDetails . "\n\n";
    $message .= "<b>⏰ Received at:</b> " . date('Y-m-d H:i:s') . "\n";
    $message .= "<b>🌐 Submission IP:</b> " . $_SERVER['REMOTE_ADDR'];
    
    // Prepare request data
    $data = [
        'chat_id' => $chatId,
        'text' => $message,
        'parse_mode' => 'HTML'
    ];
    
    // Send request to Telegram API
    $url = "https://api.telegram.org/bot" . $botToken . "/sendMessage";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($data));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 10);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    // Check if message was sent successfully
    if ($httpCode !== 200) {
        error_log('Failed to send message to Telegram. HTTP Code: ' . $httpCode);
        return false;
    }
    
    $responseData = json_decode($response, true);
    if (!isset($responseData['ok']) || $responseData['ok'] !== true) {
        error_log('Telegram API error: ' . json_encode($responseData));
        return false;
    }
    
    // Send file if uploaded (optional - won't fail if file sending fails)
    if ($filePath && file_exists($filePath)) {
        sendFileToTelegram($botToken, $chatId, $filePath, $fullName);
    }
    
    return true;
}

/**
 * Send file to Telegram
 */
function sendFileToTelegram($botToken, $chatId, $filePath, $senderName) {
    if (!file_exists($filePath)) {
        error_log('File does not exist: ' . $filePath);
        return false;
    }
    
    $fileName = basename($filePath);
    
    $url = "https://api.telegram.org/bot" . $botToken . "/sendDocument";
    
    $postFields = [
        'chat_id' => $chatId,
        'caption' => '📎 File from order by ' . $senderName,
        'parse_mode' => 'HTML',
        'document' => new CURLFile($filePath, mime_content_type($filePath), $fileName)
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_POST, 1);
    curl_setopt($ch, CURLOPT_POSTFIELDS, $postFields);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_TIMEOUT, 30);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        error_log('Telegram file upload failed: ' . $response);
        return false;
    }
    
    return true;
}

/**
 * Log request to a text file (optional backup)
 */
function logRequest($fullName, $phone, $company, $email, $orderDetails, $fileName = null) {
    $logFile = __DIR__ . '/order_requests.log';
    
    $logEntry = "\n" . str_repeat("=", 80) . "\n";
    $logEntry .= "[" . date('Y-m-d H:i:s') . "] New Order Request\n";
    $logEntry .= "Name: $fullName\n";
    $logEntry .= "Phone: $phone\n";
    $logEntry .= "Company: $company\n";
    $logEntry .= "Email: $email\n";
    $logEntry .= "IP Address: " . $_SERVER['REMOTE_ADDR'] . "\n";
    if ($fileName) {
        $logEntry .= "File: $fileName\n";
    }
    $logEntry .= "Details:\n$orderDetails\n";
    
    // Append to log file (create if doesn't exist)
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}

/**
 * Sanitize input to prevent XSS attacks
 */
function sanitizeInput($input) {
    return htmlspecialchars(stripslashes(trim($input)), ENT_QUOTES, 'UTF-8');
}
?>
