<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'subscription-storage.php';
$currentUser = requireAuthenticatedUser();
header('Content-Type: application/json; charset=utf-8');

function demoPaymentResponse(int $status, array $payload): never
{
    http_response_code($status);
    echo json_encode($payload, JSON_UNESCAPED_SLASHES);
    exit;
}

if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    header('Allow: POST');
    demoPaymentResponse(405, ['error' => 'Use POST to complete the checkout demo.']);
}

try {
    $request = json_decode(file_get_contents('php://input'), true, 512, JSON_THROW_ON_ERROR);
} catch (JsonException $exception) {
    demoPaymentResponse(400, ['error' => 'Invalid demo checkout request.']);
}

$csrfToken = (string) ($request['csrf_token'] ?? '');
if (empty($_SESSION['csrf_token']) || !hash_equals($_SESSION['csrf_token'], $csrfToken)) {
    demoPaymentResponse(403, ['error' => 'Your session expired. Refresh checkout and try again.']);
}

$method = (string) ($request['method'] ?? '');
if (!in_array($method, ['card', 'upi', 'paypal'], true)) {
    demoPaymentResponse(422, ['error' => 'Choose one of the displayed demo payment methods.']);
}

try {
    $database = subscriptionDatabase();
    $existing = $database->prepare(
        'SELECT expires_at, mode FROM music_subscriptions WHERE user_id = :user_id'
    );
    $existing->execute([':user_id' => $currentUser['id']]);
    $existingSubscription = $existing->fetch(PDO::FETCH_ASSOC);
    $now = new DateTimeImmutable('now', new DateTimeZone('UTC'));
    if ($existingSubscription
        && $existingSubscription['mode'] !== 'demo'
        && new DateTimeImmutable($existingSubscription['expires_at'], new DateTimeZone('UTC')) > $now) {
        demoPaymentResponse(409, ['error' => 'A verified subscription is already active. The demo cannot replace it.']);
    }
    $existingExpiry = $existingSubscription['expires_at'] ?? null;
    $currentExpiry = $existingExpiry
        ? new DateTimeImmutable((string) $existingExpiry, new DateTimeZone('UTC'))
        : null;
    $start = $currentExpiry !== null && $currentExpiry > $now ? $currentExpiry : $now;
    $expiry = $start->modify('+1 month');
    $demoReference = 'DEMO-' . bin2hex(random_bytes(12));

    $database->beginTransaction();
    $subscription = $database->prepare(
        'INSERT INTO music_subscriptions (user_id, plan, started_at, expires_at, payment_id, mode)
         VALUES (:user_id, :plan, :started_at, :expires_at, :payment_id, "demo")
         ON CONFLICT(user_id) DO UPDATE SET
            plan = excluded.plan,
            started_at = excluded.started_at,
            expires_at = excluded.expires_at,
            payment_id = excluded.payment_id,
            mode = "demo"'
    );
    $subscription->execute([
        ':user_id' => $currentUser['id'],
        ':plan' => 'unlimited_individual',
        ':started_at' => $start->format('Y-m-d H:i:s'),
        ':expires_at' => $expiry->format('Y-m-d H:i:s'),
        ':payment_id' => $demoReference,
    ]);
    $database->commit();
    unset($_SESSION['csrf_token']);

    demoPaymentResponse(200, [
        'success' => true,
        'message' => 'Demo complete using ' . strtoupper($method) . '. No payment was made or verified. Demo plan active until ' . $expiry->format('M j, Y') . '.',
    ]);
} catch (Throwable $exception) {
    if (isset($database) && $database->inTransaction()) {
        $database->rollBack();
    }
    error_log('Demo checkout failed: ' . $exception->getMessage());
    demoPaymentResponse(503, ['error' => 'Could not save the demo plan. Please try again later.']);
}
