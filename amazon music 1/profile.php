<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
require_once __DIR__ . DIRECTORY_SEPARATOR . 'subscription-storage.php';
$currentUser = requireAuthenticatedUser();
$activeSubscription = currentMusicSubscription(subscriptionDatabase(), (int) $currentUser['id']);
$initial = mb_strtoupper(mb_substr(trim($currentUser['name']), 0, 1, 'UTF-8'), 'UTF-8');
$displayName = htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8');
$email = htmlspecialchars($currentUser['email'], ENT_QUOTES, 'UTF-8');
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Profile - Amazon Music</title>
    <link rel="stylesheet" href="style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">
</head>
<body class="profile-page">
    <header class="profile-header">
        <a href="home.php" class="profile-back" aria-label="Back to Home">
            <i class="fa-solid fa-arrow-left" aria-hidden="true"></i>
        </a>
        <h1>My Profile</h1>
        <button class="profile-settings" type="button" data-profile-action="settings" aria-label="Account settings">
            <i class="fa-solid fa-gear" aria-hidden="true"></i>
        </button>
    </header>

    <main class="profile-content">
        <section class="profile-identity" aria-label="Account information">
            <div class="profile-avatar" aria-hidden="true"><?= htmlspecialchars($initial, ENT_QUOTES, 'UTF-8') ?></div>
            <div class="profile-identity-copy">
                <h2><?= $displayName ?></h2>
                <p><?= $email ?></p>
                <span class="profile-plan"><i class="fa-solid fa-music" aria-hidden="true"></i> <?= $activeSubscription !== null ? ($activeSubscription['mode'] === 'demo' ? 'Amazon Music Unlimited (Demo)' : 'Amazon Music Unlimited') : 'Amazon Music Free' ?></span>
            </div>
        </section>

        <section class="profile-stats" aria-label="Your music activity">
            <a class="profile-stat" href="home.php?view=library&amp;section=favorites">
                <strong id="profileFavoriteCount">0</strong>
                <span>Favorites</span>
            </a>
            <a class="profile-stat" href="home.php?view=library&amp;section=playlists">
                <strong id="profilePlaylistCount">0</strong>
                <span>Playlists</span>
            </a>
            <a class="profile-stat" href="home.php?view=library&amp;section=saved">
                <strong id="profileSavedCount">0</strong>
                <span>Saved</span>
            </a>
        </section>

        <section class="profile-menu" aria-label="Profile options">
            <button class="profile-menu-item profile-menu-admin" type="button" data-profile-action="admin">
                <i class="fa-solid fa-shield-halved" aria-hidden="true"></i>
                <span>Admin Panel (Catalog &amp; User)</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </button>
            <button class="profile-menu-item" type="button" data-profile-action="music">
                <i class="fa-solid fa-headphones" aria-hidden="true"></i>
                <span>My Music Library</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </button>
            <a class="profile-menu-item" href="subscription.php">
                <i class="fa-solid fa-award" aria-hidden="true"></i>
                <span>Upgrade Subscription</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </a>
            <button class="profile-menu-item" type="button" data-profile-action="settings">
                <i class="fa-solid fa-gear" aria-hidden="true"></i>
                <span>Settings</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </button>
            <button class="profile-menu-item" type="button" data-profile-action="help">
                <i class="fa-regular fa-circle-question" aria-hidden="true"></i>
                <span>Help &amp; Support</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </button>
            <button class="profile-menu-item" type="button" data-profile-action="about">
                <i class="fa-solid fa-circle-info" aria-hidden="true"></i>
                <span>About Amazon Music</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </button>
            <a class="profile-menu-item profile-signout" href="logout.php">
                <i class="fa-solid fa-right-from-bracket" aria-hidden="true"></i>
                <span>Sign out</span>
                <i class="fa-solid fa-chevron-right profile-chevron" aria-hidden="true"></i>
            </a>
        </section>
    </main>

    <nav class="profile-nav" aria-label="Main navigation">
        <a href="home.php"><i class="fa-solid fa-house" aria-hidden="true"></i><span>Home</span></a>
        <a href="categories.php"><i class="fa-solid fa-magnifying-glass" aria-hidden="true"></i><span>Search</span></a>
        <a href="home.php?view=library"><i class="fa-solid fa-heart" aria-hidden="true"></i><span>Library</span></a>
        <a class="active" href="profile.php" aria-current="page"><i class="fa-solid fa-user" aria-hidden="true"></i><span>Profile</span></a>
    </nav>

    <dialog class="profile-dialog" id="profileDialog">
        <form method="dialog">
            <button class="profile-dialog-close" aria-label="Close">&times;</button>
        </form>
        <h2 id="profileDialogTitle"></h2>
        <p id="profileDialogMessage"></p>
        <a class="profile-dialog-signout" id="profileDialogSignout" href="logout.php" hidden>Sign out</a>
    </dialog>

    <script>
        function readProfileList(key) {
            try {
                const stored = localStorage.getItem(key);
                if (!stored) return [];
                const value = JSON.parse(stored);
                return Array.isArray(value) ? value : [];
            } catch (error) {
                return [];
            }
        }

        document.getElementById('profileFavoriteCount').textContent = readProfileList('favorites').length;
        const profilePlaylists = readProfileList('songPlaylists');
        document.getElementById('profilePlaylistCount').textContent = profilePlaylists.length;
        const savedSongKeys = new Set();
        profilePlaylists.forEach((playlist) => {
            if (!Array.isArray(playlist.songs)) return;
            playlist.songs.forEach((song) => {
                if (!song) return;
                savedSongKeys.add(song.src || `${song.title || ''}|${song.artist || ''}`);
            });
        });
        document.getElementById('profileSavedCount').textContent = savedSongKeys.size;
        const dialog = document.getElementById('profileDialog');
        const dialogTitle = document.getElementById('profileDialogTitle');
        const dialogMessage = document.getElementById('profileDialogMessage');
        const dialogSignout = document.getElementById('profileDialogSignout');
        const profileMessages = {
            admin: ['Admin Panel', 'Admin tools are not enabled for this app yet. Save this action for a future admin dashboard.',
            ],
            settings: ['Settings', 'Your account is registered and signed in. Use Sign out to end this session.'],
            help: ['Help & Support', 'Support contact options are not configured in this version yet.'],
            about: ['About Amazon Music', 'Your personal music library. Enjoy your music and manage your account here.']
        };

        document.querySelectorAll('[data-profile-action]').forEach((button) => {
            button.addEventListener('click', () => {
                const action = button.dataset.profileAction;
                if (action === 'music') {
                    window.location.href = 'home.php#myMusicSection';
                    return;
                }
                if (!profileMessages[action]) {
                    return;
                }
                const [title, message] = profileMessages[action];
                dialogTitle.textContent = title;
                dialogMessage.textContent = message;
                dialogSignout.hidden = action !== 'settings';
                dialog.showModal();
            });
        });
    </script>
</body>
</html>
