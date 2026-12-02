<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'subscription-storage.php';
requireAuthenticatedUser();
if (empty($_SESSION['csrf_token'])) {
    $_SESSION['csrf_token'] = bin2hex(random_bytes(32));
}
$csrfToken = htmlspecialchars($_SESSION['csrf_token'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Checkout &amp; Payment - Amazon Music</title>
    <link rel="stylesheet" href="style.css?v=demo-checkout">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>
<body class="subscription-page checkout-page">
    <header class="subscription-header">
        <a href="subscription.php" class="subscription-back" aria-label="Back to subscriptions">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <h1>Checkout &amp; Payment</h1>
        <span aria-hidden="true"></span>
    </header>

    <main class="checkout-content">
        <div class="checkout-demo-banner" role="note">
            <i class="fa-solid fa-flask" aria-hidden="true"></i>
            DEMO ONLY — NO REAL PAYMENT
        </div>

        <section class="checkout-order" aria-label="Selected plan">
            <div>
                <h2>Unlimited Individual</h2>
                <p>One month · no automatic renewal</p>
            </div>
            <strong>&#8377;100</strong>
        </section>

        <section class="checkout-methods" aria-labelledby="paymentMethodTitle">
            <h2 id="paymentMethodTitle">Select Payment Method</h2>
            <div class="checkout-method-list" role="group" aria-label="Demo payment method">
                <button class="checkout-method" type="button" data-method="card" aria-pressed="false">
                    <i class="fa-regular fa-credit-card" aria-hidden="true"></i>
                    <span>Credit / Debit Card <small>Demo only — do not enter card details</small></span>
                </button>
                <button class="checkout-method selected" type="button" data-method="upi" aria-pressed="true">
                    <i class="fa-solid fa-qrcode" aria-hidden="true"></i>
                    <span>UPI / Google Pay / PhonePe (QR Scanner) <small>Fake QR for display only</small></span>
                </button>
                <button class="checkout-method" type="button" data-method="paypal" aria-pressed="false">
                    <i class="fa-brands fa-paypal" aria-hidden="true"></i>
                    <span>PayPal <small>Demo only — no PayPal connection</small></span>
                </button>
            </div>
        </section>

        <section class="checkout-demo-panel" id="demoPaymentPanel" aria-live="polite">
            <h2 id="demoPanelTitle">Demo UPI QR</h2>
            <p id="demoPanelDescription">This decorative code is not a payment QR. Scanning it cannot send or receive money.</p>
            <div class="fake-qr-wrap" aria-label="Decorative fake QR code, not payable">
                <canvas id="fakeQr" width="168" height="168" aria-hidden="true"></canvas>
                <span>DEMO</span>
            </div>
            <p class="fake-qr-caption">NOT PAYABLE · DO NOT SCAN TO PAY</p>
            <button class="subscription-continue" id="simulatePayment" type="button">
                Simulate Successful Demo Payment
            </button>
            <p class="checkout-demo-disclaimer" id="checkoutStatus" role="status">
                This only simulates checkout completion. No payment is made or verified.
            </p>
        </section>
    </main>

    <script>
        const csrfToken = '<?= $csrfToken ?>';
        const methodButtons = Array.from(document.querySelectorAll('.checkout-method'));
        const panelTitle = document.getElementById('demoPanelTitle');
        const panelDescription = document.getElementById('demoPanelDescription');
        const fakeQr = document.getElementById('fakeQr');
        const fakeQrWrap = document.querySelector('.fake-qr-wrap');
        const fakeQrCaption = document.querySelector('.fake-qr-caption');
        const checkoutStatus = document.getElementById('checkoutStatus');
        const simulateButton = document.getElementById('simulatePayment');
        let selectedMethod = 'upi';
        let completing = false;

        function drawDecorativeCode() {
            const context = fakeQr.getContext('2d');
            const cells = 21;
            const cellSize = fakeQr.width / cells;
            let seed = 20261026;
            const randomBit = () => {
                seed = (seed * 9301 + 49297) % 233280;
                return seed % 2 === 0;
            };
            context.fillStyle = '#fff9e8';
            context.fillRect(0, 0, fakeQr.width, fakeQr.height);

            for (let row = 0; row < cells; row += 1) {
                for (let column = 0; column < cells; column += 1) {
                    const inLabelArea = row >= 9 && row <= 11 && column >= 5 && column <= 15;
                    if (!inLabelArea && randomBit()) {
                        context.fillStyle = '#15242a';
                        context.fillRect(column * cellSize, row * cellSize, cellSize, cellSize);
                    }
                }
            }

            [[0, 0], [cells - 7, 0], [0, cells - 7]].forEach(([left, top]) => {
                context.fillStyle = '#fff9e8';
                context.fillRect(left * cellSize, top * cellSize, 7 * cellSize, 7 * cellSize);
                context.fillStyle = '#15242a';
                context.fillRect((left + 1) * cellSize, (top + 1) * cellSize, 5 * cellSize, 5 * cellSize);
                context.fillStyle = '#fff9e8';
                context.fillRect((left + 2) * cellSize, (top + 2) * cellSize, 3 * cellSize, 3 * cellSize);
                context.fillStyle = '#15242a';
                context.fillRect((left + 3) * cellSize, (top + 3) * cellSize, cellSize, cellSize);
            });
            context.fillStyle = '#fff9e8';
            context.font = 'bold 10px Arial';
            context.textAlign = 'center';
            context.fillText('DEMO ONLY', fakeQr.width / 2, fakeQr.height / 2 + 3);
        }

        function updateMethod(method) {
            selectedMethod = method;
            methodButtons.forEach((button) => {
                const selected = button.dataset.method === method;
                button.classList.toggle('selected', selected);
                button.setAttribute('aria-pressed', String(selected));
            });
            if (method === 'upi') {
                panelTitle.textContent = 'Demo UPI QR';
                panelDescription.textContent = 'This decorative code is not a payment QR. Scanning it cannot send or receive money.';
                fakeQrWrap.hidden = false;
                fakeQrCaption.hidden = false;
                simulateButton.hidden = false;
            } else if (method === 'card') {
                panelTitle.textContent = 'Demo Card Checkout';
                panelDescription.textContent = 'Card processing is not connected. Do not enter or share card numbers, expiry dates, or CVV.';
                fakeQrWrap.hidden = true;
                fakeQrCaption.hidden = true;
                simulateButton.hidden = false;
            } else {
                panelTitle.textContent = 'Demo PayPal Checkout';
                panelDescription.textContent = 'PayPal is not connected. No PayPal login or payment details are requested.';
                fakeQrWrap.hidden = true;
                fakeQrCaption.hidden = true;
                simulateButton.hidden = false;
            }
            checkoutStatus.textContent = 'This only simulates checkout completion. No payment is made or verified.';
        }

        methodButtons.forEach((button) => {
            button.addEventListener('click', () => updateMethod(button.dataset.method));
        });
        drawDecorativeCode();

        simulateButton.addEventListener('click', async () => {
            if (completing) return;
            completing = true;
            simulateButton.disabled = true;
            simulateButton.textContent = 'Completing demo…';
            checkoutStatus.textContent = 'Saving demo-only status…';
            try {
                const response = await fetch('complete-demo-payment.php', {
                    method: 'POST',
                    credentials: 'same-origin',
                    headers: {'Content-Type': 'application/json'},
                    body: JSON.stringify({method: selectedMethod, csrf_token: csrfToken})
                });
                const result = await response.json();
                if (!response.ok) {
                    throw new Error(result.error || 'Could not complete the demo.');
                }
                checkoutStatus.textContent = result.message;
                simulateButton.textContent = 'Demo Complete';
                simulateButton.hidden = true;
                const profileLink = document.createElement('a');
                profileLink.className = 'subscription-continue checkout-profile-link';
                profileLink.href = 'profile.php';
                profileLink.textContent = 'Return to Profile';
                simulateButton.after(profileLink);
            } catch (error) {
                checkoutStatus.textContent = error.message;
                simulateButton.disabled = false;
                simulateButton.textContent = 'Try Demo Again';
                completing = false;
            }
        });
    </script>
</body>
</html>
