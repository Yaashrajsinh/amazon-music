<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
startAppSession();

if (!empty($_SESSION['user'])) {
    header('Location: home.php');
    exit;
}

$error = '';
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $name = trim((string) ($_POST['name'] ?? ''));
    $email = trim((string) ($_POST['email'] ?? ''));
    $password = (string) ($_POST['password'] ?? '');
    $confirmPassword = (string) ($_POST['confirm_password'] ?? '');

    if ($name === '' || filter_var($email, FILTER_VALIDATE_EMAIL) === false) {
        $error = 'Enter your name and a valid email address.';
    } elseif (strlen($password) < 8) {
        $error = 'Password must be at least 8 characters long.';
    } elseif ($password !== $confirmPassword) {
        $error = 'Passwords do not match.';
    } else {
        try {
            if (registerUser($name, $email, $password)) {
                header('Location: login.php?registered=1');
                exit;
            }
            $error = 'An account with that email already exists. Please sign in.';
        } catch (Throwable $exception) {
            error_log('Registration error: ' . $exception->getMessage());
            http_response_code(500);
            $error = 'Registration is unavailable. Please try again later.';
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Create Account - Music App</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>
<body class="login-page register-page">
    <div class="login-background"></div>
    <main class="login-card register-card">
        <a class="register-back" href="login.php" aria-label="Back to sign in">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <h1>Create Account</h1>
        <p class="login-subtitle">Create an account to start listening</p>

        <?php if ($error !== ''): ?>
            <p class="register-message" role="alert"><?= htmlspecialchars($error, ENT_QUOTES, 'UTF-8') ?></p>
        <?php endif; ?>

        <form class="login-form" id="register-form" method="post" action="register.php">
            <div class="login-field">
                <i class="fa-regular fa-user" aria-hidden="true"></i>
                <label class="visually-hidden" for="full-name">Full Name</label>
                <input type="text" id="full-name" name="name" placeholder="Full Name" autocomplete="name" required>
            </div>
            <div class="login-field">
                <i class="fa-regular fa-envelope" aria-hidden="true"></i>
                <label class="visually-hidden" for="register-email">Email</label>
                <input type="email" id="register-email" name="email" placeholder="Email" autocomplete="email" required>
            </div>
            <div class="login-field">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <label class="visually-hidden" for="register-password">Password</label>
                <input type="password" id="register-password" name="password" placeholder="Password" autocomplete="new-password" minlength="8" required>
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                </button>
            </div>
            <div class="login-field">
                <i class="fa-solid fa-lock" aria-hidden="true"></i>
                <label class="visually-hidden" for="confirm-password">Confirm Password</label>
                <input type="password" id="confirm-password" name="confirm_password" placeholder="Confirm Password" autocomplete="new-password" minlength="8" required>
                <button class="password-toggle" type="button" aria-label="Show password" aria-pressed="false">
                    <i class="fa-solid fa-eye" aria-hidden="true"></i>
                </button>
            </div>
            <button type="submit" class="login-btn">Register</button>
        </form>
        <p class="login-footer">Already have an account? <a href="login.php">Sign In</a></p>
    </main>
    <script>
        document.querySelectorAll('.password-toggle').forEach((toggle) => {
            toggle.addEventListener('click', () => {
                const input = toggle.parentElement.querySelector('input');
                const visible = input.type === 'text';
                input.type = visible ? 'password' : 'text';
                toggle.setAttribute('aria-pressed', String(!visible));
                toggle.setAttribute('aria-label', visible ? 'Show password' : 'Hide password');
                toggle.querySelector('i').classList.toggle('fa-eye', visible);
                toggle.querySelector('i').classList.toggle('fa-eye-slash', !visible);
            });
        });

        const form = document.getElementById('register-form');
        const password = document.getElementById('register-password');
        const confirmation = document.getElementById('confirm-password');
        function checkPasswords() {
            confirmation.setCustomValidity(
                confirmation.value && confirmation.value !== password.value
                    ? 'Passwords do not match.'
                    : ''
            );
        }
        password.addEventListener('input', checkPasswords);
        confirmation.addEventListener('input', checkPasswords);
    </script>
</body>
</html>
