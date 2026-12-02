<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
startAppSession();

if (!empty($_SESSION['user'])) {
    header('Location: home.php');
    exit;
}

try {
    $destination = registeredUserCount() > 0 ? 'login.php' : 'register.php';
} catch (Throwable $exception) {
    error_log('Account storage error: ' . $exception->getMessage());
    http_response_code(500);
    exit('Account storage is unavailable. Please try again later.');
}

header('Location: ' . $destination);
exit;
