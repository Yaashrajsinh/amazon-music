<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
$currentUser = requireAuthenticatedUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Music App</title>

<link rel="stylesheet" href="style.css">
<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

</head>
<body class="home-page">

<header class="home-header">
    <div class="home-greeting">
        <p>Good evening</p>
        <h1><?= htmlspecialchars($currentUser['name'], ENT_QUOTES, 'UTF-8') ?></h1>
    </div>
    <div class="home-header-actions">
        <button class="home-add-music" type="button" onclick="openAddModal()" aria-label="Add music">
            <i class="fa-solid fa-plus" aria-hidden="true"></i>
        </button>
        <a class="home-settings" href="profile.php" aria-label="My profile">
            <i class="fa-solid fa-user" aria-hidden="true"></i>
        </a>
    </div>
</header>

<!-- Add Music Modal -->
<div class="modal" id="addModal">
<div class="modal-box">
<h3>Add Music</h3>
<p class="modal-sub">Choose how you want to add a song</p>

<div class="modal-tabs">
<button class="active" data-addtab="upload">Upload File</button>
<button data-addtab="link">Online Link</button>
</div>

<div class="add-panel" id="uploadPanel">
<input type="file" id="musicFile" accept="audio/*" multiple>
<label for="musicFile" class="file-drop">Click to choose MP3 files from your computer</label>
</div>

<div class="add-panel" id="linkPanel" style="display:none;">
<input type="text" id="musicLink" placeholder="Paste online music URL here...">
<input type="text" id="linkTitle" placeholder="Song title (optional)">
</div>

<button class="modal-add" onclick="addMusicFromInput()">Add to My Music</button>
<button class="modal-close" onclick="closeAddModal()">Close</button>
</div>
</div>

<main class="home-content">
    <section class="section home-collection">
        <div class="home-section-heading">
            <h2>Recently Played</h2>
        </div>
        <div class="recently-played" id="recentlyPlayed"></div>
    </section>

    <section class="section home-collection quick-picks-section">
        <div class="home-section-heading">
            <h2>Quick Picks</h2>
        </div>
        <div id="songSections"></div>
    </section>

    <section class="section home-collection">
        <div class="home-section-heading">
            <h2>Recommended For You</h2>
        </div>
        <div class="recommended-songs" id="recommendedSongs"></div>
    </section>

<!-- Liked Songs -->

<section class="section" id="favoritesSection">

<h3>Liked Songs</h3>

<div id="favoriteList"></div>

</section>

<!-- Saved Songs -->

<section class="section" id="savedSection">

<h3>Saved Songs</h3>

<div id="savedList"></div>

</section>

<!-- My Music -->

<section class="section" id="myMusicSection">

<h3>My Music</h3>

<div class="cards" id="myMusicList">

</div>

</section>
</main>

<!-- Mini Player -->

<div class="player">

<img src="https://picsum.photos/60?11">

<div class="player-info">

<h4>Shape of You</h4>

<p>Ed Sheeran</p>

<div class="progress-wrap">
<span class="time current">0:00</span>
<div class="progress" id="progress">
<div class="fill" id="progressFill"></div>
</div>
<span class="time total">0:00</span>
</div>

</div>

<div class="controls">

<i class="fa-solid fa-backward"></i>

<i class="fa-solid fa-play"></i>

<i class="fa-solid fa-forward"></i>

	<button class="player-like" aria-pressed="false" title="Like song">
		<i class="fa-solid fa-heart"></i>
	</button>

	<button class="player-save" aria-pressed="false" title="Save song">
		<i class="fa-regular fa-bookmark"></i>
	</button>

</div>

</div>

<!-- Bottom Navigation -->

<nav aria-label="Main navigation">

<a class="active nav-link" data-nav="home" href="home.php">

<i class="fa-solid fa-house"></i>

<span>Home</span>

</a>

<a class="nav-link" href="categories.php">

<i class="fa-solid fa-magnifying-glass"></i>

<span>Search</span>

</a>

<a class="nav-link" data-nav="library" href="home.php?view=library">

<i class="fa-solid fa-heart"></i>

<span>Library</span>

</a>

<a class="nav-link" href="profile.php">

<i class="fa-solid fa-user"></i>

<span>Profile</span>

</a>

</nav>

<div class="library-overlay hidden" id="libraryOverlay">
    <div class="library-window">
        <div class="library-header">
            <div>
                <h2>Library</h2>
                <p>Liked songs and saved songs in one fullscreen view.</p>
            </div>
            <button class="library-close" id="libraryClose" aria-label="Close library">&times;</button>
        </div>

        <div class="library-content">
            <section class="library-section" id="libraryFavoritesSection">
                <h3>Liked Songs</h3>
                <div class="library-list" id="overlayFavoriteList"></div>
            </section>

            <section class="library-section" id="libraryPlaylistsSection">
                <h3>Playlists</h3>
                <div class="library-list" id="overlayPlaylistList"></div>
            </section>

            <section class="library-section" id="librarySavedSection">
                <h3>Saved Songs</h3>
                <div class="library-list" id="overlaySavedList"></div>
            </section>

        </div>
    </div>
</div>

<div class="nowplaying-overlay hidden" id="nowPlayingOverlay">
    <div class="nowplaying-window">
        <button class="nowplaying-close" id="nowPlayingClose" aria-label="Close now playing">&times;</button>
        <div class="nowplaying-cover">
            <img id="nowPlayingImg" src="https://picsum.photos/400" alt="Now playing cover">
        </div>
        <div class="nowplaying-info">
            <h2 id="nowPlayingTitle">Song Title</h2>
            <p id="nowPlayingArtist">Artist Name</p>
            <div class="nowplaying-progress-wrap">
                <span id="nowCurrentTime">0:00</span>
                <div class="nowprogress" id="nowProgress">
                    <div class="nowfill" id="nowProgressFill"></div>
                </div>
                <span id="nowTotalTime">0:00</span>
            </div>
            <div class="nowplaying-controls">
                <button class="nowplaying-btn" id="nowPlayingPrev" aria-label="Previous"><i class="fa-solid fa-backward"></i></button>
                <button class="nowplaying-btn" id="nowPlayingToggle" aria-label="Play/Pause"><i class="fa-solid fa-play"></i></button>
                <button class="nowplaying-btn" id="nowPlayingNext" aria-label="Next"><i class="fa-solid fa-forward"></i></button>
            </div>
            <div class="nowplaying-actions">
                <button class="player-like" id="nowPlayingLike" aria-pressed="false" title="Like song"><i class="fa-solid fa-heart"></i></button>
                <button class="player-save" id="nowPlayingSave" aria-pressed="false" title="Save song"><i class="fa-regular fa-bookmark"></i></button>
            </div>
        </div>
    </div>
</div>

<div class="save-playlist-modal hidden" id="savePlaylistModal">
    <div class="save-playlist-box">
        <div class="save-playlist-header">
            <div>
                <h3>Save to playlist</h3>
                <p>Select an existing playlist or create a new one.</p>
            </div>
            <button class="modal-close" id="savePlaylistClose" aria-label="Close">&times;</button>
        </div>
        <div class="save-song-details">
            <img id="savePlaylistSongImg" src="https://picsum.photos/70" alt="Song cover">
            <div>
                <h4 id="savePlaylistSongTitle">Song Title</h4>
                <p id="savePlaylistSongArtist">Artist Name</p>
            </div>
        </div>
        <div class="playlists-panel">
            <div class="playlists-header">
                <span>Choose playlist</span>
                <button class="playlist-add-btn" id="showCreatePlaylist">+ Create Playlist</button>
            </div>
            <div id="playlistOptions" class="playlist-options"></div>
        </div>
        <div class="create-playlist-panel hidden" id="createPlaylistPanel">
            <input type="text" id="newPlaylistName" placeholder="Enter playlist name">
            <button class="modal-add" id="createPlaylistBtn">Create</button>
        </div>
        <button class="modal-add" id="confirmSavePlaylistBtn">Save to playlist</button>
    </div>
</div>

<!-- Hidden audio element used by the player -->
<audio id="audio"></audio>

<div id="toastContainer" class="toast-container"></div>

<script src="songs.js?v=202611231217"></script>
<script src="script.js?v=202611231217"></script>

</body>
</html>
