<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'subscription-storage.php';
$currentUser = requireAuthenticatedUser();
$activeSubscription = currentMusicSubscription(subscriptionDatabase(), (int) $currentUser['id']);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Amazon Music Unlimited - Subscription</title>
    <link rel="stylesheet" href="style.css?v=demo-checkout">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>
<body class="subscription-page">
    <header class="subscription-header">
        <a href="profile.php" class="subscription-back" aria-label="Back to profile">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <h1>Amazon Music Unlimited</h1>
        <span aria-hidden="true"></span>
    </header>

    <main class="subscription-content">
        <section class="subscription-intro">
            <i class="fa-solid fa-award" aria-hidden="true"></i>
            <h2>Unlimited Music, Zero Ads</h2>
            <p>Experience the ultimate music listening experience with HD audio quality.</p>
        </section>

        <section class="subscription-plans" aria-label="Available subscription plans">
            <button class="subscription-plan" type="button" data-plan="free" aria-pressed="false">
                <span class="subscription-plan-heading">
                    <strong>Free Tier</strong>
                    <span class="subscription-price">&#8377;0 <small>/ month</small></span>
                </span>
                <span class="subscription-rule"></span>
                <span class="subscription-benefits">
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Standard streaming</span>
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Shuffle playback</span>
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Contains ads</span>
                </span>
            </button>

            <button class="subscription-plan selected" type="button" data-plan="unlimited" aria-pressed="true">
                <span class="subscription-plan-heading">
                    <strong>Unlimited Individual</strong>
                    <span class="subscription-price">&#8377;100 <small>/ month</small></span>
                </span>
                <span class="subscription-rule"></span>
                <span class="subscription-benefits">
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Ad-free music listening</span>
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Unlimited skips</span>
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> Spatial &amp; HD audio</span>
                    <span><i class="fa-solid fa-check" aria-hidden="true"></i> One-month access, no auto-renewal</span>
                </span>
            </button>
        </section>

        <?php if ($activeSubscription !== null): ?>
            <p class="subscription-current" id="subscriptionCurrent" role="status">
                <?= $activeSubscription['mode'] === 'demo' ? 'Demo plan' : 'Unlimited Individual' ?> is active until <?= htmlspecialchars(date('M j, Y', strtotime($activeSubscription['expires_at'] . ' UTC')), ENT_QUOTES, 'UTF-8') ?>.
            </p>
        <?php endif; ?>
        <button class="subscription-continue" id="subscriptionContinue" type="button">Continue to checkout</button>
        <p class="subscription-notice" id="subscriptionNotice" role="status" aria-live="polite">
            Demo checkout only. No real payment will be requested or collected.
        </p>
    </main>

    <script>
        const planCards = Array.from(document.querySelectorAll('.subscription-plan'));
        const notice = document.getElementById('subscriptionNotice');
        const continueButton = document.getElementById('subscriptionContinue');
        let selectedPlan = 'unlimited';

        planCards.forEach((card) => {
            card.addEventListener('click', () => {
                selectedPlan = card.dataset.plan;
                planCards.forEach((plan) => {
                    const selected = plan === card;
                    plan.classList.toggle('selected', selected);
                    plan.setAttribute('aria-pressed', String(selected));
                });
                continueButton.textContent = selectedPlan === 'free'
                    ? 'Continue with Free Tier'
                    : 'Continue to checkout';
                notice.textContent = selectedPlan === 'free'
                    ? 'Free Tier does not require payment.'
                    : 'Demo checkout only. No real payment will be requested or collected.';
            });
        });

        continueButton.addEventListener('click', async () => {
            if (selectedPlan === 'free') {
                notice.textContent = 'Free Tier selected. No payment was taken.';
                return;
            }
            window.location.href = 'checkout.php';
        });
    </script>
</body>
</html>
