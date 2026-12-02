// ------------------------------
// Music App Script
// ------------------------------

const audio = document.getElementById("audio");
const RECENTLY_PLAYED_KEY = "recentlyPlayedSongs";
const playIcons = document.querySelectorAll(".controls .fa-play");

const playerTitle = document.querySelector(".player h4");
const playerArtist = document.querySelector(".player p");
const playerImg = document.querySelector(".player img");

const currentTimeEl = document.querySelector(".time.current");
const totalTimeEl = document.querySelector(".time.total");
const progressFill = document.getElementById("progressFill");
const progress = document.getElementById("progress");
const playerLikeBtn = document.querySelector(".player-like");
const playerSaveBtn = document.querySelector(".player-save");
const libraryOverlay = document.getElementById("libraryOverlay");
const libraryCloseBtn = document.getElementById("libraryClose");
const overlayFavoriteList = document.getElementById("overlayFavoriteList");
const overlayPlaylistList = document.getElementById("overlayPlaylistList");
const overlaySavedList = document.getElementById("overlaySavedList");
const nowPlayingOverlay = document.getElementById("nowPlayingOverlay");
const nowPlayingCloseBtn = document.getElementById("nowPlayingClose");
const nowPlayingImg = document.getElementById("nowPlayingImg");
const nowPlayingTitle = document.getElementById("nowPlayingTitle");
const nowPlayingArtist = document.getElementById("nowPlayingArtist");
const nowCurrentTimeEl = document.getElementById("nowCurrentTime");
const nowTotalTimeEl = document.getElementById("nowTotalTime");
const nowPlayingProgress = document.getElementById("nowProgress");
const nowPlayingProgressFill = document.getElementById("nowProgressFill");
const nowPlayingPrev = document.getElementById("nowPlayingPrev");
const nowPlayingToggle = document.getElementById("nowPlayingToggle");
const nowPlayingNext = document.getElementById("nowPlayingNext");
const nowPlayingLikeBtn = document.getElementById("nowPlayingLike");
const nowPlayingSaveBtn = document.getElementById("nowPlayingSave");
const savePlaylistModal = document.getElementById("savePlaylistModal");
const savePlaylistClose = document.getElementById("savePlaylistClose");
const showCreatePlaylist = document.getElementById("showCreatePlaylist");
const createPlaylistPanel = document.getElementById("createPlaylistPanel");
const newPlaylistName = document.getElementById("newPlaylistName");
const createPlaylistBtn = document.getElementById("createPlaylistBtn");
const confirmSavePlaylistBtn = document.getElementById("confirmSavePlaylistBtn");
const playlistOptions = document.getElementById("playlistOptions");
const savePlaylistSongImg = document.getElementById("savePlaylistSongImg");
const savePlaylistSongTitle = document.getElementById("savePlaylistSongTitle");
const savePlaylistSongArtist = document.getElementById("savePlaylistSongArtist");

let currentIndex = 0;
let playing = false;

// Build a playlist from all song rows (with data-src)
let playlist = [];

// Render the song categories from SONG_DATA into the page
const FAVORITES_KEY = "favorites";
const SAVED_KEY = "songPlaylists";
let favorites = [];
let playlists = [];
let savedSongs = [];
let currentSaveSong = null;
let selectedPlaylistIndex = null;

function escapeHtml(text) {
    return text.replace(/&/g, "&amp;").replace(/</g, "&lt;").replace(/>/g, "&gt;").replace(/\"/g, "&quot;").replace(/'/g, "&#39;");
}

function loadFavorites() {
    const stored = JSON.parse(localStorage.getItem(FAVORITES_KEY)) || [];
    favorites = stored.map(item => {
        if (typeof item === "string") {
            return { src: "", title: item, artist: "", img: "" };
        }
        return {
            src: item.src || "",
            title: item.title || "",
            artist: item.artist || "",
            img: item.img || ""
        };
    });
}

function saveFavorites() {
    localStorage.setItem(FAVORITES_KEY, JSON.stringify(favorites));
}

function loadPlaylists() {
    const stored = JSON.parse(localStorage.getItem(SAVED_KEY)) || [];
    playlists = stored.map(item => ({
        name: item.name || "New Playlist",
        songs: Array.isArray(item.songs) ? item.songs.map(song => ({
            src: song.src || "",
            title: song.title || "",
            artist: song.artist || "",
            img: song.img || ""
        })) : []
    }));
    updateSavedSongsFromPlaylists();
}

function savePlaylists() {
    localStorage.setItem(SAVED_KEY, JSON.stringify(playlists));
}

function updateSavedSongsFromPlaylists() {
    const map = {};
    savedSongs = [];
    playlists.forEach(pl => {
        pl.songs.forEach(song => {
            const key = song.src || (song.title + "|" + song.artist);
            if (!map[key]) {
                map[key] = true;
                savedSongs.push(song);
            }
        });
    });
}

function getPlaylistNamesForSong(song) {
    if (!song || !song.title) return [];
    const names = [];
    playlists.forEach(pl => {
        const exists = pl.songs.some(s => {
            if (s.src && song.src) return s.src === song.src;
            return s.title === song.title && s.artist === song.artist;
        });
        if (exists) names.push(pl.name);
    });
    return names;
}

function getPlaylistLabel(song) {
    const playlistNames = getPlaylistNamesForSong(song);
    if (!playlistNames.length) return "";
    return '<p class="playlist-label">Saved in: ' + escapeHtml(playlistNames.join(", ")) + '</p>';
}

function isSaved(song) {
    return savedSongs.some(f => {
        if (f.src && song.src) {
            return f.src === song.src;
        }
        return f.title === song.title && f.artist === song.artist;
    });
}

function removeSongFromPlaylists(song) {
    if (!song || !song.title) return;
    playlists.forEach(pl => {
        pl.songs = pl.songs.filter(s => {
            if (s.src && song.src) return s.src !== song.src;
            return !(s.title === song.title && s.artist === song.artist);
        });
    });
    savePlaylists();
    updateSavedSongsFromPlaylists();
}

function toggleSaved(song) {
    if (!song || !song.title) return;
    removeSongFromPlaylists(song);
    updatePlayerSave();
    updateNowPlayingButtons();
    renderSavedSongs();
    if (libraryOverlay && !libraryOverlay.classList.contains('hidden')) {
        renderLibraryOverlay();
    }
}

function addSongToPlaylist(song, playlistIndex) {
    if (!song || !song.title || typeof playlistIndex !== 'number' || !playlists[playlistIndex]) return false;
    const playlist = playlists[playlistIndex];
    const exists = playlist.songs.some(s => {
        if (s.src && song.src) return s.src === song.src;
        return s.title === song.title && s.artist === song.artist;
    });
    if (!exists) {
        playlist.songs.push({ src: song.src || "", title: song.title, artist: song.artist || "", img: song.img || "" });
        savePlaylists();
        updateSavedSongsFromPlaylists();
        return true;
    }
    return false;
}

function createPlaylist(name) {
    const trimmed = name.trim();
    if (!trimmed) return false;
    playlists.push({ name: trimmed, songs: [] });
    selectedPlaylistIndex = playlists.length - 1;
    savePlaylists();
    renderPlaylistOptions();
    return true;
}

function saveSongToDefaultPlaylist(song) {
    if (!song || !song.title) return false;
    if (playlists.length === 0) {
        createPlaylist("Saved Songs");
    }
    return addSongToPlaylist(song, 0);
}

function favoriteIndex(song) {
    return favorites.findIndex(f => {
        if (f.src && song.src) {
            return f.src === song.src;
        }
        return f.title === song.title && f.artist === song.artist;
    });
}

function isFavorite(song) {
    return favoriteIndex(song) !== -1;
}

function toggleFavorite(song) {
    if (!song || !song.title) return;

    const idx = favoriteIndex(song);
    if (idx !== -1) {
        favorites.splice(idx, 1);
    } else {
        favorites.push({ src: song.src || "", title: song.title, artist: song.artist || "", img: song.img || "" });
    }
    saveFavorites();
    renderFavorites();
    if (libraryOverlay && !libraryOverlay.classList.contains('hidden')) {
        renderOverlayFavorites();
    }
    renderSongSections();
    updatePlayerLike();
}

function showToast(message) {
    const container = document.getElementById('toastContainer');
    if (!container) return;
    const toast = document.createElement('div');
    toast.className = 'toast-message';
    toast.innerText = message;
    container.appendChild(toast);
    setTimeout(() => {
        toast.classList.add('hide');
        setTimeout(() => toast.remove(), 300);
    }, 2200);
}

function updatePlayerLike() {
    if (!playerLikeBtn || !playlist[currentIndex]) return;
    const song = playlist[currentIndex];
    if (isFavorite(song)) {
        playerLikeBtn.classList.add('liked');
        playerLikeBtn.setAttribute('aria-pressed', 'true');
        playerLikeBtn.title = "Remove from liked songs";
    } else {
        playerLikeBtn.classList.remove('liked');
        playerLikeBtn.setAttribute('aria-pressed', 'false');
        playerLikeBtn.title = "Like song";
    }
}

function updatePlayerSave() {
    if (!playerSaveBtn || !playlist[currentIndex]) return;
    const song = playlist[currentIndex];
    const icon = playerSaveBtn.querySelector('i');
    const saved = isSaved(song);
    if (saved) {
        playerSaveBtn.classList.add('saved');
        playerSaveBtn.setAttribute('aria-pressed', 'true');
        playerSaveBtn.title = "Remove from saved songs";
        icon.classList.remove('fa-regular');
        icon.classList.add('fa-solid');
    } else {
        playerSaveBtn.classList.remove('saved');
        playerSaveBtn.setAttribute('aria-pressed', 'false');
        playerSaveBtn.title = "Save song";
        icon.classList.remove('fa-solid');
        icon.classList.add('fa-regular');
    }
    if (nowPlayingSaveBtn) {
        const nowIcon = nowPlayingSaveBtn.querySelector('i');
        nowPlayingSaveBtn.classList.toggle('saved', saved);
        nowPlayingSaveBtn.setAttribute('aria-pressed', saved ? 'true' : 'false');
        nowPlayingSaveBtn.title = saved ? "Remove from saved songs" : "Save song";
        if (nowIcon) {
            nowIcon.classList.toggle('fa-solid', saved);
            nowIcon.classList.toggle('fa-regular', !saved);
        }
    }
}

function updateNowPlayingButtons() {
    if (!playlist[currentIndex]) return;
    const song = playlist[currentIndex];
    if (nowPlayingLikeBtn) {
        const liked = isFavorite(song);
        nowPlayingLikeBtn.classList.toggle('liked', liked);
        nowPlayingLikeBtn.setAttribute('aria-pressed', liked ? 'true' : 'false');
        nowPlayingLikeBtn.title = liked ? "Remove from liked songs" : "Like song";
    }
    if (nowPlayingSaveBtn) {
        const saved = isSaved(song);
        nowPlayingSaveBtn.classList.toggle('saved', saved);
        nowPlayingSaveBtn.setAttribute('aria-pressed', saved ? 'true' : 'false');
        nowPlayingSaveBtn.title = saved ? "Remove from saved songs" : "Save song";
        const nowIcon = nowPlayingSaveBtn.querySelector('i');
        if (nowIcon) {
            nowIcon.classList.toggle('fa-solid', saved);
            nowIcon.classList.toggle('fa-regular', !saved);
        }
    }
}

function updateNowPlayingInfo() {
    if (!nowPlayingOverlay) return;
    const song = playlist[currentIndex];
    if (!song) return;
    if (nowPlayingImg) nowPlayingImg.src = song.img || "https://picsum.photos/400";
    if (nowPlayingTitle) nowPlayingTitle.innerText = song.title;
    if (nowPlayingArtist) nowPlayingArtist.innerText = song.artist;
    updateNowPlayingButtons();
}

function findSongData(title, artist, src) {
    const normalizedTitle = title.trim();
    const normalizedArtist = artist.trim();
    for (const cat of SONG_DATA) {
        for (const song of cat.songs) {
            if ((song.title === normalizedTitle && song.artist === normalizedArtist) || song.src === src) {
                return { ...song, img: song.img || "https://picsum.photos/70" };
            }
        }
    }
    return { src, title, artist, img: "https://picsum.photos/70" };
}

function renderSongSections() {
    const container = document.getElementById("songSections");
    if (!container || typeof SONG_DATA === "undefined") return;

    let html = "";
    let imgCounter = 1;

    SONG_DATA.forEach(cat => {
        html += '<section class="section">';
        html += '<h3>' + cat.category + '</h3>';

        cat.songs.forEach(song => {
            let img = song.img;
            if (!img) img = "https://picsum.photos/70?" + imgCounter;
            imgCounter++;
                const liked = isFavorite(song);
            const likeIconClass = 'song-like' + (liked ? ' liked' : '');
            html += '<div class="song" data-src="' + song.src + '">';
              html += '<img src="' + img + '">';
              html += '<div class="song-info">';
              html += '<h4>' + song.title + '</h4>';
              html += '<p>' + song.artist + '</p>';
              html += '</div>';
              html += '<div class="song-actions">';
              html += '<button class="' + likeIconClass + '" data-title="' + escapeHtml(song.title) + '" data-artist="' + escapeHtml(song.artist) + '" aria-pressed="' + (liked ? 'true' : 'false') + '" title="Like">';
              html += '<i class="fa-solid fa-heart"></i>';
              html += '</button>';
              html += '<i class="fa-solid fa-play"></i>';
              html += '</div>';
              html += '</div>';
        });

        html += '</section>';
    });

    container.innerHTML = html;
}

function renderHomeCollections() {
    const recentContainer = document.getElementById("recentlyPlayed");
    const recommendedContainer = document.getElementById("recommendedSongs");
    if (!recentContainer && !recommendedContainer) return;

    const recentSources = JSON.parse(localStorage.getItem(RECENTLY_PLAYED_KEY)) || [];
    let recentSongs = recentSources
        .map(src => playlist.find(song => song.src === src))
        .filter(Boolean);

    if (!recentSongs.length) {
        recentSongs = playlist.slice(0, 5);
    }

    const createCard = (song, className) => {
        const card = document.createElement("button");
        card.type = "button";
        card.className = className;
        card.innerHTML = '<img alt=""><strong></strong><span></span>';
        card.querySelector("img").src = song.img || "https://picsum.photos/200";
        card.querySelector("img").alt = song.title + " album cover";
        card.querySelector("strong").textContent = song.title;
        card.querySelector("span").textContent = song.artist;
        card.addEventListener("click", () => {
            const index = playlist.findIndex(item => item.src === song.src);
            if (index === -1) return;
            loadSong(index);
            playSong();
        });
        return card;
    };

    if (recentContainer) {
        recentContainer.replaceChildren(...recentSongs.slice(0, 8).map(song => createCard(song, "recent-card")));
    }

    if (recommendedContainer) {
        recommendedContainer.replaceChildren(...playlist.slice(0, 8).map(song => createCard(song, "recommended-card")));
    }
}

function renderFavorites() {
    const list = document.getElementById("favoriteList");
    if (!list) return;
    list.innerHTML = "";
    if (favorites.length === 0) {
        list.innerHTML = '<p style="color:#999;">No liked songs yet. Tap the heart to add songs to the Like playlist.</p>';
        return;
    }
    favorites.forEach((song, i) => {
        const songData = findSongData(song.title, song.artist, song.src);
        const card = document.createElement("div");
        card.className = "song favorite-song";
        card.innerHTML =
            '<div class="song-left">' +
            '<img src="' + (songData.img || ('https://picsum.photos/70?' + (i + 200))) + '">' +
            '<div><h4>' + songData.title + '</h4><p>' + songData.artist + '</p></div>' +
            '</div>' +
            '<button class="song-like liked" data-title="' + escapeHtml(songData.title) + '" data-artist="' + escapeHtml(songData.artist) + '" aria-pressed="true" title="Remove from Likes">' +
            '<i class="fa-solid fa-heart"></i>' +
            '</button>';

        card.addEventListener("click", function (e) {
            if (e.target.closest(".song-like")) return;
            const idx = playlist.findIndex(p => p.src === songData.src);
            if (idx === -1) {
                playlist.push({ src: songData.src, title: songData.title, artist: songData.artist, img: songData.img, el: card });
                loadSong(playlist.length - 1);
                playSong();
            } else {
                loadSong(idx);
                playSong();
            }
        });

        list.appendChild(card);
    });
}

function renderSavedSongs() {
    const list = document.getElementById("savedList");
    if (!list) return;
    list.innerHTML = "";
    if (savedSongs.length === 0) {
        list.innerHTML = '<p style="color:#999;">No saved songs yet. Tap the bookmark icon to add songs to Saved.</p>';
        return;
    }
    savedSongs.forEach((song, i) => {
        const songData = findSongData(song.title, song.artist, song.src);
        const card = document.createElement("div");
        card.className = "song saved-song";
        card.innerHTML =
            '<div class="song-left">' +
            '<img src="' + (songData.img || ('https://picsum.photos/70?' + (i + 300))) + '">' +
            '<div class="song-info"><h4>' + songData.title + '</h4><p>' + songData.artist + '</p>' + getPlaylistLabel(songData) + '</div>' +
            '</div>' +
            '<button class="saved-toggle saved" data-title="' + escapeHtml(songData.title) + '" data-artist="' + escapeHtml(songData.artist) + '" aria-pressed="true" title="Remove from Saved">' +
            '<i class="fa-solid fa-bookmark"></i>' +
            '</button>';

        card.addEventListener("click", function (e) {
            if (e.target.closest(".saved-toggle")) return;
            const idx = playlist.findIndex(p => p.src === songData.src);
            if (idx === -1) {
                playlist.push({ src: songData.src, title: songData.title, artist: songData.artist, img: songData.img, el: card });
                loadSong(playlist.length - 1);
                playSong();
            } else {
                loadSong(idx);
                playSong();
            }
        });

        list.appendChild(card);
    });
}

function buildPlaylist() {
    playlist = [];
    document.querySelectorAll("#songSections .song").forEach(song => {
        const src = song.getAttribute("data-src");
        if (!src) return;
        playlist.push({
            src,
            title: song.querySelector("h4").innerText,
            artist: song.querySelector("p").innerText,
            img: song.querySelector("img").getAttribute("src"),
            el: song
        });
    });
}

// Update the interface to reflect which song is active
function setActiveSong() {
    document.querySelectorAll(".song").forEach(s => s.classList.remove("active"));
    if (playlist[currentIndex] && playlist[currentIndex].el) {
        playlist[currentIndex].el.classList.add("active");
    }
}

// Load a song into the player (by index)
function loadSong(index) {
    if (!playlist.length) return;
    currentIndex = index;
    const song = playlist[currentIndex];
    audio.src = song.src;
    playerTitle.innerText = song.title;
    playerArtist.innerText = song.artist;
    playerImg.src = song.img;
    setActiveSong();
    updatePlayerLike();
    updatePlayerSave();
    updateNowPlayingInfo();

    // Reset progress
    currentTimeEl.innerText = "0:00";
    totalTimeEl.innerText = "0:00";
    progressFill.style.width = "0%";
    if (nowCurrentTimeEl) nowCurrentTimeEl.innerText = "0:00";
    if (nowTotalTimeEl) nowTotalTimeEl.innerText = "0:00";
    if (nowPlayingProgressFill) nowPlayingProgressFill.style.width = "0%";
}

// Format seconds as m:ss
function formatTime(sec) {
    if (sec === Infinity || isNaN(sec) || sec < 0) return "0:00";
    const m = Math.floor(sec / 60);
    const s = Math.floor(sec % 60);
    return m + ":" + (s < 10 ? "0" : "") + s;
}

function updateNowPlayingToggleIcon() {
    if (!nowPlayingToggle) return;
    const icon = nowPlayingToggle.querySelector('i');
    if (!icon) return;
    if (audio.paused) {
        icon.classList.remove('fa-pause');
        icon.classList.add('fa-play');
    } else {
        icon.classList.remove('fa-play');
        icon.classList.add('fa-pause');
    }
}

function updateProgressUI() {
    if (!audio) return;
    currentTimeEl.innerText = formatTime(audio.currentTime);
    if (nowCurrentTimeEl) nowCurrentTimeEl.innerText = formatTime(audio.currentTime);
    if (audio.duration && audio.duration !== Infinity && !isNaN(audio.duration)) {
        totalTimeEl.innerText = formatTime(audio.duration);
        if (nowTotalTimeEl) nowTotalTimeEl.innerText = formatTime(audio.duration);
        const pct = (audio.currentTime / audio.duration) * 100;
        progressFill.style.width = pct + "%";
        if (nowPlayingProgressFill) nowPlayingProgressFill.style.width = pct + "%";
    }
}

function seekAudio(pct) {
    if (!audio.duration || audio.duration === Infinity || isNaN(audio.duration)) return;
    pct = Math.max(0, Math.min(1, pct));
    audio.currentTime = pct * audio.duration;
    updateProgressUI();
}

// Play the currently loaded song
function openNowPlayingOverlay() {
    if (!nowPlayingOverlay) return;
    nowPlayingOverlay.classList.remove('hidden');
    document.body.classList.add('library-open');
    updateNowPlayingInfo();
    updateNowPlayingToggleIcon();
}

function closeNowPlayingOverlay() {
    if (!nowPlayingOverlay) return;
    nowPlayingOverlay.classList.add('hidden');
    document.body.classList.remove('library-open');
}

function playSong(showNowPlaying = true) {
    if (!playlist.length) return;
    const playerElement = document.querySelector(".player");
    if (playerElement) playerElement.classList.add("is-visible");

    const recentSources = JSON.parse(localStorage.getItem(RECENTLY_PLAYED_KEY)) || [];
    const currentSource = playlist[currentIndex].src;
    const updatedRecentSources = [currentSource, ...recentSources.filter(src => src !== currentSource)].slice(0, 8);
    localStorage.setItem(RECENTLY_PLAYED_KEY, JSON.stringify(updatedRecentSources));
    renderHomeCollections();

    audio.play();
    playing = true;
    document.querySelectorAll(".controls .fa-pause").forEach(i => {
        i.classList.remove("fa-pause");
        i.classList.add("fa-play");
    });
    const activeIcon = document.querySelector(".controls .fa-play");
    if (activeIcon) {
        activeIcon.classList.remove("fa-play");
        activeIcon.classList.add("fa-pause");
    }
    updateNowPlayingInfo();
    updateNowPlayingToggleIcon();
    if (showNowPlaying && nowPlayingOverlay && nowPlayingOverlay.classList.contains('hidden')) {
        openNowPlayingOverlay();
    }
}

// Pause the current song
function pauseSong() {
    audio.pause();
    playing = false;
    document.querySelectorAll(".controls .fa-pause").forEach(i => {
        i.classList.remove("fa-pause");
        i.classList.add("fa-play");
    });
    if (nowPlayingToggle) {
        const icon = nowPlayingToggle.querySelector('i');
        if (icon) {
            icon.classList.remove('fa-pause');
            icon.classList.add('fa-play');
        }
    }
}

// Toggle play / pause on the mini player
function togglePlay() {
    if (!playlist.length) return;
    if (audio.paused) {
        playSong();
    } else {
        pauseSong();
    }
}

// Go to the next song
function nextSong() {
    if (!playlist.length) return;
    currentIndex = (currentIndex + 1) % playlist.length;
    loadSong(currentIndex);
    playSong();
}

// Go to the previous song
function prevSong() {
    if (!playlist.length) return;
    currentIndex = (currentIndex - 1 + playlist.length) % playlist.length;
    loadSong(currentIndex);
    playSong();
}

// ------------------------------
// Event Listeners
// ------------------------------

// Play button on each song row and favorite button handling
document.addEventListener("click", function (e) {
    const heart = e.target.closest(".song-like");
    if (heart) {
        e.preventDefault();
        e.stopPropagation();
        const songEl = heart.closest(".song");
        const title = heart.getAttribute("data-title");
        const artist = heart.getAttribute("data-artist");
        const src = songEl?.getAttribute("data-src") || "";
        const song = findSongData(title, artist, src);

        toggleFavorite(song);
        const liked = isFavorite(song);
        heart.classList.toggle('liked', liked);
        heart.setAttribute('aria-pressed', liked ? 'true' : 'false');
        showToast(liked ? 'Song added to liked songs' : 'Song removed from liked songs');
        return;
    }


    const playerLike = e.target.closest(".player-like");
    if (playerLike) {
        if (!playlist.length) return;
        toggleFavorite(playlist[currentIndex]);
        const liked = isFavorite(playlist[currentIndex]);
        playerLike.classList.toggle('liked', liked);
        playerLike.setAttribute('aria-pressed', liked ? 'true' : 'false');
        renderFavorites();
        showToast(liked ? 'Song added to liked songs' : 'Song removed from liked songs');
        return;
    }

    const nowLike = e.target.closest("#nowPlayingLike");
    if (nowLike) {
        if (!playlist.length) return;
        toggleFavorite(playlist[currentIndex]);
        updateNowPlayingButtons();
        showToast(isFavorite(playlist[currentIndex]) ? 'Song added to liked songs' : 'Song removed from liked songs');
        return;
    }

    const savedRemove = e.target.closest(".saved-toggle");
    if (savedRemove) {
        e.preventDefault();
        e.stopPropagation();
        const title = savedRemove.getAttribute("data-title");
        const artist = savedRemove.getAttribute("data-artist");
        const song = findSongData(title, artist, "");
        toggleSaved(song);
        showToast('Song removed from saved songs');
        renderSavedSongs();
        renderLibraryOverlay();
        if (playlist[currentIndex] && playlist[currentIndex].title === title && playlist[currentIndex].artist === artist) {
            updatePlayerSave();
        }
        return;
    }

    const song = e.target.closest(".song");
    if (!song) return;
    const src = song.getAttribute("data-src");
    if (!src) return;
    const idx = playlist.findIndex(p => p.src === src);
    if (idx === currentIndex) {
        togglePlay();
    } else {
        loadSong(idx);
        playSong();
    }
});

// Controls (play/pause/next/prev)
document.querySelectorAll(".controls i").forEach(control => {
    control.addEventListener("click", function () {
        if (this.classList.contains("fa-play") || this.classList.contains("fa-pause")) {
            togglePlay();
        } else if (this.classList.contains("fa-forward")) {
            nextSong();
        } else if (this.classList.contains("fa-backward")) {
            prevSong();
        }
    });
});

if (nowPlayingCloseBtn) {
    nowPlayingCloseBtn.addEventListener('click', closeNowPlayingOverlay);
}
if (nowPlayingToggle) {
    nowPlayingToggle.addEventListener('click', togglePlay);
}
if (nowPlayingPrev) {
    nowPlayingPrev.addEventListener('click', prevSong);
}
if (nowPlayingNext) {
    nowPlayingNext.addEventListener('click', nextSong);
}
if (nowPlayingSaveBtn) {
    nowPlayingSaveBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (!playlist.length) return;
        openSavePlaylistModal(playlist[currentIndex]);
    });
}
if (playerSaveBtn && playerSaveBtn !== nowPlayingSaveBtn) {
    playerSaveBtn.addEventListener('click', function (e) {
        e.preventDefault();
        e.stopPropagation();
        if (!playlist.length) return;
        openSavePlaylistModal(playlist[currentIndex]);
    });
}

// Audio timeupdate -> update progress bar
audio.addEventListener("timeupdate", () => {
    updateProgressUI();
});

// When the browser discovers the real duration (e.g. local MP3 metadata),
// update the total time display + reset progress immediately.
function updateDurationDisplay() {
    if (audio.duration && audio.duration !== Infinity && !isNaN(audio.duration)) {
        updateProgressUI();
    }
}
audio.addEventListener("loadedmetadata", updateDurationDisplay);
audio.addEventListener("durationchange", updateDurationDisplay);

// Click on progress bar to seek
progress.addEventListener("click", function (e) {
    if (!audio.duration || audio.duration === Infinity || isNaN(audio.duration)) return;
    const rect = this.getBoundingClientRect();
    const pct = (e.clientX - rect.left) / rect.width;
    seekAudio(pct);
});

// Auto play next when song ends
audio.addEventListener("ended", nextSong);

// Banner "Play Now" button
const bannerButton = document.querySelector(".banner button");
if (bannerButton) {
    bannerButton.addEventListener("click", function () {
        if (!playlist.length) return;
        loadSong(0);
        playSong();
    });
}

// ------------------------------
// Add Music (Upload / Online Link)
// ------------------------------

function openAddModal() {
    document.getElementById("addModal").classList.add("show");
}

function closeAddModal() {
    document.getElementById("addModal").classList.remove("show");
}

// Switch between Upload and Link panels
document.querySelectorAll(".modal-tabs button").forEach(btn => {
    btn.addEventListener("click", function () {
        document.querySelectorAll(".modal-tabs button").forEach(b => b.classList.remove("active"));
        this.classList.add("active");
        const tab = this.getAttribute("data-addtab");
        document.getElementById("uploadPanel").style.display = tab === "upload" ? "block" : "none";
        document.getElementById("linkPanel").style.display = tab === "link" ? "block" : "none";
    });
});

// Load user-added songs from localStorage
let myMusic = JSON.parse(localStorage.getItem("myMusic")) || [];

function renderMyMusic() {
    const list = document.getElementById("myMusicList");
    if (!list) return;
    list.innerHTML = "";
    if (myMusic.length === 0) {
        list.innerHTML = '<p style="color:#999;">No songs yet. Click "Add Music" to add your own.</p>';
        return;
    }
    myMusic.forEach((song, i) => {
        const card = document.createElement("div");
        card.className = "card my-music-card";
        card.innerHTML =
            '<img src="https://picsum.photos/200?' + (i + 50) + '">' +
            '<h4>' + song.title + '</h4>' +
            '<p>' + song.artist + '</p>';

        // Click to play user's song
        card.addEventListener("click", function () {
            const src = song.src;
            const idx = playlist.findIndex(p => p.src === src);
            if (idx === -1) {
                playlist.push({
                    src,
                    title: song.title,
                    artist: song.artist,
                    img: card.querySelector("img").getAttribute("src"),
                    el: null
                });
                currentIndex = playlist.length - 1;
                loadSong(currentIndex);
                playSong();
            } else {
                if (idx === currentIndex) {
                    togglePlay();
                } else {
                    loadSong(idx);
                    playSong();
                }
            }
        });

        list.appendChild(card);
    });
}

// Add music from file upload or online link
function addMusicFromInput() {
    const linkInput = document.getElementById("musicLink");
    const titleInput = document.getElementById("linkTitle");
    const fileInput = document.getElementById("musicFile");

    let added = false;

    // Handle online link
    const link = linkInput.value.trim();
    if (link) {
        let title = titleInput.value.trim() || "My Song";
        let artist = "Online";
        // Try to guess title from filename
        const filename = link.substring(link.lastIndexOf("/") + 1).split("?")[0];
        if (filename && filename !== link) {
            title = filename.replace(/\.[^.]+$/, "").replace(/_/g, " ");
        }
        myMusic.push({ src: link, title, artist });
        added = true;
        linkInput.value = "";
        titleInput.value = "";
    }

    // Handle uploaded files
    if (fileInput.files.length > 0) {
        Array.from(fileInput.files).forEach(file => {
            const url = URL.createObjectURL(file);
            const name = file.name.replace(/\.[^.]+$/, "").replace(/_/g, " ");
            myMusic.push({ src: url, title: name, artist: "My Music" });
        });
        added = true;
        fileInput.value = "";
    }

    if (added) {
        localStorage.setItem("myMusic", JSON.stringify(myMusic));
        renderMyMusic();
        closeAddModal();
        alert("Music added! 🎵");
    } else {
        alert("Please choose a file or paste an online link.");
    }
}

// ------------------------------
// Save Last Played Song (via delegation)
// ------------------------------

document.addEventListener("click", function (e) {
    const song = e.target.closest(".song");
    if (!song) return;
    const title = song.querySelector("h4").innerText;
    const artist = song.querySelector("p").innerText;
    localStorage.setItem("lastSong", title);
    localStorage.setItem("lastArtist", artist);
});

// ------------------------------
// Load Last Played Song
// ------------------------------

window.onload = function () {
    loadFavorites();
    loadPlaylists();
    renderSongSections();
    buildPlaylist();
    renderHomeCollections();
    renderMyMusic();
    renderFavorites();
    renderSavedSongs();

    setupBottomNavigation();

    const urlParams = new URLSearchParams(window.location.search);
    if (urlParams.get("view") === "library") {
        const libraryLink = document.querySelector("nav .nav-link[data-nav='library']");
        if (libraryLink) {
            document.querySelectorAll("nav .nav-link").forEach(link => link.classList.remove("active"));
            libraryLink.classList.add("active");
        }
        focusLibrarySection(urlParams.get("section"));
        openLibraryOverlay();
    }

    if (!playlist.length) return;

    // Restore the last played song (if it's still in the playlist) so the
    // title, artist, image and audio all match.
    const lastTitle = localStorage.getItem("lastSong");
    let startIndex = 0;
    if (lastTitle) {
        const idx = playlist.findIndex(p => p.title === lastTitle);
        if (idx !== -1) startIndex = idx;
    }

    loadSong(startIndex);
    updatePlayerLike();
    updatePlayerSave();
}

// ------------------------------
// Tab Buttons
// ------------------------------

const tabs = document.querySelectorAll(".tabs button");

tabs.forEach(tab => {
    tab.addEventListener("click", function () {
        tabs.forEach(btn => btn.classList.remove("active"));
        this.classList.add("active");
    });
});

function setupBottomNavigation() {
    const navLinks = document.querySelectorAll("nav .nav-link");
    navLinks.forEach(link => {
        link.addEventListener("click", function (e) {
            const navType = this.getAttribute("data-nav");
            if (!navType) return;
            e.preventDefault();
            navLinks.forEach(l => l.classList.remove("active"));
            this.classList.add("active");

            if (navType === "home") {
                closeLibraryOverlay();
                window.scrollTo({ top: 0, behavior: "smooth" });
            } else if (navType === "library") {
                focusLibrarySection(null);
                openLibraryOverlay();
            }
        });
    });

    if (libraryCloseBtn) {
        libraryCloseBtn.addEventListener("click", function () {
            closeLibraryOverlay();
            const homeLink = document.querySelector("nav .nav-link[data-nav='home']");
            if (homeLink) {
                document.querySelectorAll("nav .nav-link").forEach(l => l.classList.remove("active"));
                homeLink.classList.add("active");
            }
        });
    }

    if (savePlaylistClose) {
        savePlaylistClose.addEventListener("click", closeSavePlaylistModal);
    }
    if (showCreatePlaylist) {
        showCreatePlaylist.addEventListener("click", function () {
            if (createPlaylistPanel) {
                createPlaylistPanel.classList.toggle("hidden");
                newPlaylistName?.focus();
            }
        });
    }
    if (createPlaylistBtn) {
        createPlaylistBtn.addEventListener("click", function () {
            if (!newPlaylistName) return;
            const name = newPlaylistName.value.trim();
            if (!name) return;
            createPlaylist(name);
            newPlaylistName.value = "";
            if (createPlaylistPanel) createPlaylistPanel.classList.add("hidden");
        });
    }
    if (confirmSavePlaylistBtn) {
        confirmSavePlaylistBtn.addEventListener("click", function () {
            if (!currentSaveSong) return;
            if (selectedPlaylistIndex === null) {
                const name = newPlaylistName?.value.trim();
                if (!name) {
                    alert("Please choose or create a playlist.");
                    return;
                }
                if (!createPlaylist(name)) return;
                selectedPlaylistIndex = playlists.length - 1;
            }
            const added = addSongToPlaylist(currentSaveSong, selectedPlaylistIndex);
            if (added) {
                updatePlayerSave();
                updateNowPlayingButtons();
                renderSavedSongs();
                renderOverlaySavedSongs();
                closeSavePlaylistModal();
            } else {
                alert("Song already exists in that playlist.");
            }
        });
    }
}

function openSavePlaylistModal(song) {
    if (!savePlaylistModal || !song) return;
    currentSaveSong = song;
    savePlaylistSongImg.src = song.img || "https://picsum.photos/70";
    savePlaylistSongTitle.innerText = song.title;
    savePlaylistSongArtist.innerText = song.artist;
    selectedPlaylistIndex = playlists.length ? 0 : null;
    renderPlaylistOptions();
    if (createPlaylistPanel) createPlaylistPanel.classList.add("hidden");
    savePlaylistModal.classList.remove("hidden");
    document.body.classList.add("library-open");
}

function closeSavePlaylistModal() {
    if (!savePlaylistModal) return;
    savePlaylistModal.classList.add("hidden");
    document.body.classList.remove("library-open");
    currentSaveSong = null;
    selectedPlaylistIndex = null;
    if (newPlaylistName) newPlaylistName.value = "";
    if (createPlaylistPanel) createPlaylistPanel.classList.add("hidden");
    updatePlayerSave();
    updateNowPlayingButtons();
}

function renderPlaylistOptions() {
    if (!playlistOptions) return;
    playlistOptions.innerHTML = "";
    if (playlists.length === 0) {
        playlistOptions.innerHTML = '<p class="empty-message">No playlists yet. Create one to save this song.</p>';
        return;
    }
    playlists.forEach((playlist, index) => {
        const option = document.createElement("div");
        option.className = "playlist-option" + (selectedPlaylistIndex === index ? " selected" : "");
        option.setAttribute("data-index", index);
        option.innerHTML = '<span>' + escapeHtml(playlist.name) + '</span>' + '<span>' + playlist.songs.length + '</span>';
        option.addEventListener("click", function () {
            selectedPlaylistIndex = index;
            renderPlaylistOptions();
        });
        playlistOptions.appendChild(option);
    });
}

function openLibraryOverlay() {
    if (!libraryOverlay) return;
    renderLibraryOverlay();
    libraryOverlay.classList.remove("hidden");
    document.body.classList.add("library-open");
}

function closeLibraryOverlay() {
    if (!libraryOverlay) return;
    libraryOverlay.classList.add("hidden");
    document.body.classList.remove("library-open");
}

function renderLibraryOverlay() {
    renderOverlayFavorites();
    renderOverlayPlaylists();
    renderOverlaySavedSongs();
}

function focusLibrarySection(sectionName) {
    const sectionIds = {
        favorites: "libraryFavoritesSection",
        playlists: "libraryPlaylistsSection",
        saved: "librarySavedSection"
    };
    const focusedSectionId = sectionIds[sectionName];
    document.querySelectorAll(".library-content .library-section").forEach(section => {
        section.hidden = Boolean(focusedSectionId) && section.id !== focusedSectionId;
    });
}

function renderOverlayPlaylists() {
    if (!overlayPlaylistList) return;
    overlayPlaylistList.innerHTML = "";
    if (playlists.length === 0) {
        overlayPlaylistList.innerHTML = '<p class="empty-message">No playlists yet. Save songs to playlists to see them here.</p>';
        return;
    }
    playlists.forEach((playlist, i) => {
        const card = document.createElement("div");
        card.className = "song playlist-card";
        card.innerHTML =
            '<div class="song-left">' +
            '<div class="song-info">' +
            '<h4>' + escapeHtml(playlist.name) + '</h4>' +
            '<p>' + playlist.songs.length + ' saved song' + (playlist.songs.length !== 1 ? 's' : '') + '</p>' +
            '</div>' +
            '</div>';
        overlayPlaylistList.appendChild(card);
    });
}

function renderOverlayFavorites() {
    if (!overlayFavoriteList) return;
    overlayFavoriteList.innerHTML = "";
    if (favorites.length === 0) {
        overlayFavoriteList.innerHTML = '<p class="empty-message">No liked songs yet. Tap the heart in the player or song cards to like songs.</p>';
        return;
    }
    favorites.forEach((song, i) => {
        const songData = findSongData(song.title, song.artist, song.src);
        const card = document.createElement("div");
        card.className = "song favorite-song";
        card.innerHTML =
            '<div class="song-left">' +
            '<img src="' + (songData.img || ('https://picsum.photos/70?' + (i + 200))) + '">' +
            '<div><h4>' + songData.title + '</h4><p>' + songData.artist + '</p></div>' +
            '</div>' +
            '<button class="song-like liked" data-title="' + escapeHtml(songData.title) + '" data-artist="' + escapeHtml(songData.artist) + '" aria-pressed="true" title="Remove from Likes">' +
            '<i class="fa-solid fa-heart"></i>' +
            '</button>';

        card.addEventListener("click", function (e) {
            if (e.target.closest(".song-like")) return;
            const idx = playlist.findIndex(p => p.src === songData.src);
            if (idx === -1) {
                playlist.push({ src: songData.src, title: songData.title, artist: songData.artist, img: songData.img, el: card });
                loadSong(playlist.length - 1);
                playSong(false);
            } else {
                loadSong(idx);
                playSong(false);
            }
        });

        overlayFavoriteList.appendChild(card);
    });
}

function renderOverlaySavedSongs() {
    if (!overlaySavedList) return;
    overlaySavedList.innerHTML = "";
    if (savedSongs.length === 0 || playlists.length === 0) {
        overlaySavedList.innerHTML = '<p class="empty-message">No saved songs yet. Tap the bookmark icon in the player to save songs.</p>';
        return;
    }

    playlists.forEach((pl, playlistIndex) => {
        if (!pl.songs.length) return;
        const group = document.createElement("div");
        group.className = "playlist-group";
        const groupTitle = document.createElement("div");
        groupTitle.className = "playlist-group-title";
        groupTitle.innerHTML = '<h4>' + escapeHtml(pl.name) + '</h4><p>' + pl.songs.length + ' saved song' + (pl.songs.length !== 1 ? 's' : '') + '</p>';
        group.appendChild(groupTitle);

        pl.songs.forEach((song, i) => {
            const songData = findSongData(song.title, song.artist, song.src);
            const card = document.createElement("div");
            card.className = "song saved-song";
            card.innerHTML =
                '<div class="song-left">' +
                '<img src="' + (songData.img || ('https://picsum.photos/70?' + (playlistIndex + i + 300))) + '">' +
                '<div class="song-info"><h4>' + songData.title + '</h4><p>' + songData.artist + '</p></div>' +
                '</div>' +
                '<button class="saved-toggle saved" data-title="' + escapeHtml(songData.title) + '" data-artist="' + escapeHtml(songData.artist) + '" aria-pressed="true" title="Remove from Saved">' +
                '<i class="fa-solid fa-bookmark"></i>' +
                '</button>';

            card.addEventListener("click", function (e) {
                if (e.target.closest(".saved-toggle")) return;
                const idx = playlist.findIndex(p => p.src === songData.src);
                if (idx === -1) {
                    playlist.push({ src: songData.src, title: songData.title, artist: songData.artist, img: songData.img, el: card });
                    loadSong(playlist.length - 1);
                    playSong(false);
                } else {
                    loadSong(idx);
                    playSong(false);
                }
            });

            group.appendChild(card);
        });

        overlaySavedList.appendChild(group);
    });

    if (!overlaySavedList.children.length) {
        overlaySavedList.innerHTML = '<p class="empty-message">No saved songs yet. Tap the bookmark icon in the player to save songs.</p>';
    }
}

// ------------------------------
// Card Hover Animation
// ------------------------------

const cards = document.querySelectorAll(".card");

cards.forEach(card => {
    card.addEventListener("mouseenter", () => {
        card.style.transform = "scale(1.05)";
        card.style.transition = ".3s";
    });
    card.addEventListener("mouseleave", () => {
        card.style.transform = "scale(1)";
    });
});

// ------------------------------
// Smooth Scroll
// ------------------------------

document.documentElement.style.scrollBehavior = "smooth";
