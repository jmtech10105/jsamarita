<?php

declare(strict_types=1);

function respond(int $status, string $message): void
{
    http_response_code($status);
    header('Cache-Control: no-store');

    if (strpos($_SERVER['HTTP_ACCEPT'] ?? '', 'application/json') !== false) {
        header('Content-Type: application/json; charset=UTF-8');
        echo json_encode(['message' => $message]);
    } else {
        header('Content-Type: text/html; charset=UTF-8');
        echo '<!doctype html><html lang="en"><meta charset="utf-8"><title>Contact Us</title>';
        echo '<p>' . htmlspecialchars($message, ENT_QUOTES, 'UTF-8') . '</p>';
        echo '<p><a href="contact.html#contact">Back to Contact Us</a></p></html>';
    }

    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    respond(405, 'Please use the contact form to send a message.');
}

$name = is_string($_POST['name'] ?? null) ? trim($_POST['name']) : '';
$email = is_string($_POST['email'] ?? null) ? trim($_POST['email']) : '';
$message = is_string($_POST['message'] ?? null) ? trim($_POST['message']) : '';

if ($name === '' || mb_strlen($name) > 100 || strlen($email) > 254 ||
    !filter_var($email, FILTER_VALIDATE_EMAIL) ||
    $message === '' || mb_strlen($message) > 3000) {
    respond(422, 'Enter your name, a valid email address, and a message up to 3,000 characters.');
}

$submission = json_encode([
    'received_at' => gmdate(DATE_ATOM),
    'name' => $name,
    'email' => $email,
    'message' => $message,
], JSON_UNESCAPED_UNICODE | JSON_INVALID_UTF8_SUBSTITUTE);

// The PHP exit guard protects the inbox even if Apache ignores .htaccess.
$inbox = dirname(__DIR__) . '/contact-data/messages.php';
$file = fopen($inbox, 'c+b');
if ($file === false || !flock($file, LOCK_EX)) {
    respond(503, 'Your message could not be saved. Please try again.');
}

fseek($file, 0, SEEK_END);
$offset = ftell($file);
$entry = ($offset === 0 ? "<?php exit; __halt_compiler();\n" : '') . $submission . "\n";
$saved = fwrite($file, $entry) === strlen($entry) && fflush($file);
if (!$saved) {
    ftruncate($file, $offset);
}
fclose($file);

if (!$saved) {
    respond(503, 'Your message could not be saved. Please try again.');
}

respond(201, 'Thank you. We received your message.');
