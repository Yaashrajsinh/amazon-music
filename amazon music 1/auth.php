<?php
declare(strict_types=1);

function startAppSession(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) {
        return;
    }

    session_set_cookie_params([
        'httponly' => true,
        'secure' => !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off',
        'samesite' => 'Lax',
    ]);
    session_start();
}

function userDatabase(): PDO
{
    $privateDirectory = __DIR__ . DIRECTORY_SEPARATOR . 'private';
    if (!is_dir($privateDirectory) && !mkdir($privateDirectory, 0700, true) && !is_dir($privateDirectory)) {
        throw new RuntimeException('Unable to create private account storage.');
    }

    $database = new PDO('sqlite:' . $privateDirectory . DIRECTORY_SEPARATOR . 'users.sqlite');
    $database->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    $database->exec(
        'CREATE TABLE IF NOT EXISTS users (
            id INTEGER PRIMARY KEY AUTOINCREMENT,
            name TEXT NOT NULL,
            email TEXT NOT NULL COLLATE NOCASE UNIQUE,
            password_hash TEXT NOT NULL,
            created_at TEXT NOT NULL DEFAULT CURRENT_TIMESTAMP
        )'
    );

    return $database;
}

function registeredUserCount(): int
{
    return (int) userDatabase()->query('SELECT COUNT(*) FROM users')->fetchColumn();
}

function safeAppDestination($candidate): string
{
    if (!is_string($candidate)) {
        return 'home.php';
    }

    $parts = parse_url($candidate);
    if (
        !is_array($parts)
        || isset($parts['scheme'])
        || isset($parts['host'])
        || isset($parts['user'])
        || isset($parts['pass'])
        || isset($parts['fragment'])
    ) {
        return 'home.php';
    }

    $path = $parts['path'] ?? '';
    $allowedPages = [
        'home.php',
        'profile.php',
        'categories.php',
        'subscription.php',
        'checkout.php',
        'complete-demo-payment.php',
    ];
    if ($path === '' || $path !== basename($path) || !in_array($path, $allowedPages, true)) {
        return 'home.php';
    }

    $query = [];
    if (isset($parts['query'])) {
        parse_str($parts['query'], $query);
    }

    $queryString = http_build_query($query);
    return $path . ($queryString === '' ? '' : '?' . $queryString);
}

function registerUser(string $name, string $email, string $password): bool
{
    $statement = userDatabase()->prepare(
        'INSERT INTO users (name, email, password_hash) VALUES (:name, :email, :password_hash)'
    );

    try {
        $statement->execute([
            ':name' => $name,
            ':email' => mb_strtolower($email, 'UTF-8'),
            ':password_hash' => password_hash($password, PASSWORD_DEFAULT),
        ]);
    } catch (PDOException $exception) {
        if ($exception->getCode() === '23000' || str_contains($exception->getMessage(), 'UNIQUE constraint failed')) {
            return false;
        }
        throw $exception;
    }

    return true;
}

function authenticateUser(string $email, string $password): ?array
{
    $statement = userDatabase()->prepare(
        'SELECT id, name, email, password_hash FROM users WHERE email = :email COLLATE NOCASE'
    );
    $statement->execute([':email' => $email]);
    $user = $statement->fetch(PDO::FETCH_ASSOC);

    if (!$user || !password_verify($password, $user['password_hash'])) {
        return null;
    }

    return ['id' => (int) $user['id'], 'name' => $user['name'], 'email' => $user['email']];
}

function requireAuthenticatedUser(): array
{
    startAppSession();
    if (empty($_SESSION['user'])) {
        $request = parse_url((string) ($_SERVER['REQUEST_URI'] ?? ''));
        $page = is_array($request) ? basename((string) ($request['path'] ?? '')) : '';
        $query = is_array($request) ? (string) ($request['query'] ?? '') : '';
        $destination = safeAppDestination($page . ($query === '' ? '' : '?' . $query));
        header('Location: login.php?next=' . rawurlencode($destination));
        exit;
    }

    return $_SESSION['user'];
}
