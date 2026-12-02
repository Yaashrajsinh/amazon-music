<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
startAppSession();
$next = safeAppDestination($_GET['next'] ?? $_POST['next'] ?? 'home.php');

if (!empty($_SESSION['user'])) {
    header('Location: ' . $next);
    exit;
}

try {
    $hasAccounts = registeredUserCount() > 0;
} catch (Throwable $exception) {
    error_log('Account storage error: ' . $exception->getMessage());
    http_response_code(500);
    $storageError = 'Account storage is unavailable. Please try again later.';
    $hasAccounts = false;
}

$error = $storageError ?? '';
if ($_SERVER['REQUEST_METHOD'] === 'POST' && $error === '') {
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');

    try {
        $user = authenticateUser($email, $password);
        if ($user === null) {
            $error = 'Email or password is incorrect.';
        } else {
            session_regenerate_id(true);
            $_SESSION['user'] = $user;
            header('Location: ' . $next);
            exit;
        }
    } catch (Throwable $exception) {
        error_log('Sign-in error: ' . $exception->getMessage());
        http_response_code(500);
        $error = 'Sign-in is unavailable. Please try again later.';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login - Music App</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>
<body class="login-page">
    <div class="login-background"></div>
    <main class="login-card">
        <div class="login-icon"><i class="fa-solid fa-music"></i></div>
        <h1>Welcome Back</h1>
        <p class="login-subtitle">Sign in to continue listening</p>

        <?php if (!$hasAccounts && $error === ''): ?>
            <p class="register-message" role="status">No account yet? Register first, then return here to sign in.</p>
        <?php endif; ?>
        <?php if (isset($_GET['registered'])): ?>
            <p class="register-message" role="status">Your account is ready. Sign in with your email and password.</p>
        <?php endif; ?>
        <?php if ($error !== ''): ?>
            <p class="register-message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="login-form" action="login.php" method="post">
            <input type="hidden" name="next" value="<?= htmlspecialchars($next, ENT_QUOTES, 'UTF-8') ?>">
            <div class="login-field">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <label class="visually-hidden" for="email">Email</label>
                <input type="email" id="email" name="email" placeholder="Email" autocomplete="email" required>
            </div>
            <div class="login-field">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <label class="visually-hidden" for="password">Password</label>
                <input type="password" id="password" name="password" placeholder="Password" autocomplete="current-password" required>
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                </button>
            </div>
            <button type="submit" class="login-btn">Sign In</button>
        </form>

        <p class="login-footer">Don't have an account? <a href="register.php">Register</a></p>
    </main>
    <script>
        const passwordInput = document.getElementById('password');
        const passwordToggle = document.querySelector('.password-toggle');
        const passwordIcon = passwordToggle.querySelector('i');

        passwordToggle.addEventListener('click', () => {
            const isPasswordVisible = passwordInput.type === 'text';
            passwordInput.type = isPasswordVisible ? 'password' : 'text';
            passwordToggle.setAttribute('aria-pressed', String(!isPasswordVisible));
            passwordToggle.setAttribute('aria-label', isPasswordVisible ? 'Show password' : 'Hide password');
            passwordIcon.classList.toggle('fa-eye', isPasswordVisible);
            passwordIcon.classList.toggle('fa-eye-slash', !isPasswordVisible);
        });
    </script>
</body>
</html>
