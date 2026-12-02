<?php
declare(strict_types=1);

require_once __DIR__ . DIRECTORY_SEPARATOR . 'auth.php';
requireAuthenticatedUser();
?>
<!DOCTYPE html>
<html lang="en">
<head>
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
<title>Find Music</title>

<link rel="stylesheet" href="style.css">

<link rel="stylesheet"
href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.6.0/css/all.min.css">

<style>

.search-box{
    padding:20px;
}

.search-box input{
    width:100%;
    padding:15px 20px;
    border:none;
    border-radius:30px;
    background:#1b1b1b;
    color:white;
    font-size:16px;
    outline:none;
}

.category-title{
    padding:20px;
    font-size:24px;
}

.grid{

display:grid;

grid-template-columns:repeat(2,1fr);

gap:15px;

padding:0 20px;

}

.box{

height:120px;

border-radius:18px;

display:flex;

align-items:flex-end;

padding:18px;

font-size:18px;

font-weight:bold;

cursor:pointer;

transition:.3s;

}

.box:hover{

transform:scale(1.04);

}

.red{background:#D32F2F;}
.blue{background:#1976D2;}
.green{background:#2E7D32;}
.purple{background:#7B1FA2;}
.orange{background:#EF6C00;}
.pink{background:#C2185B;}
.gray{background:#424242;}
.teal{background:#00796B;}

.unlimited{

margin:20px;

background:#1565C0;

border-radius:18px;

padding:20px;

}

.unlimited h2{

margin-bottom:8px;

}

.filter{

display:flex;

gap:10px;

padding:0 20px 20px;

}

.filter button{

border:none;

background:#1e1e1e;

color:white;

padding:10px 20px;

border-radius:25px;

cursor:pointer;

}

.filter button:hover{

background:#00a8ff;

}

.results-header{
    display:flex;
    align-items:center;
    gap:12px;
    padding:0 20px 12px;
}

.results-header h3{
    margin:0;
    font-size:20px;
}

</style>

</head>

<body>

<header>

<div class="profile">

<i class="fa-solid fa-user"></i>

</div>

<h2>Find</h2>

<button class="add-music-btn" onclick="openAddModal()">
<i class="fa-solid fa-plus"></i> Add Music
</button>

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

<div class="search-box">

<input type="text" id="search" placeholder="Search songs, artists...">

</div>

<!-- Search results will appear here -->
<div id="searchResults" class="search-results"></div>

<div class="unlimited">

<h2>Amazon Music Unlimited</h2>

<p>100 Million songs Ad-Free</p>

</div>

<div class="filter">

<button>Podcasts</button>

<button>Live</button>

</div>

<h2 class="category-title">Moods & Activities</h2>

<div class="grid">

<div class="box red">Workout</div>

<div class="box blue">Party</div>

<div class="box green">Relax</div>

<div class="box purple">Sleep</div>

<div class="box orange">Travel</div>

<div class="box pink">Study</div>

<div class="box teal">Focus</div>

<div class="box gray">Romance</div>

</div>

<h2 class="category-title">Music Genres</h2>

<div class="grid">

<div class="box blue">Bollywood</div>

<div class="box red">Hollywood</div>

<div class="box green">Punjabi</div>

<div class="box purple">Gujarati</div>

<div class="box orange">Hip Hop</div>

<div class="box pink">Pop</div>

<div class="box teal">Rock</div>

<div class="box gray">Classical</div>

</div>

<div class="player">

<img src="https://picsum.photos/60">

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

</div>

</div>

<!-- Hidden audio element used by the player -->
<audio id="audio"></audio>

<nav aria-label="Main navigation">

<a class="nav-link" href="home.php">

<i class="fa-solid fa-house"></i>

<span>Home</span>

</a>

<a class="active nav-link" href="categories.php" aria-current="page">

<i class="fa-solid fa-magnifying-glass"></i>

<span>Search</span>

</a>

<a class="nav-link" href="home.php?view=library">

<i class="fa-solid fa-heart"></i>

<span>Library</span>

</a>

<a class="nav-link" href="profile.php">

<i class="fa-solid fa-user"></i>

<span>Profile</span>

</a>

</nav>

<script src="songs.js?v=202611231217"></script>
<script src="script.js?v=202611231217"></script>

<script>
const search = document.getElementById("search");
const boxes = document.querySelectorAll(".box");
const resultsContainer = document.getElementById("searchResults");

function renderSongResult(song) {
    const img = song.img || "https://picsum.photos/70";
    return '<div class="song" data-src="' + (song.src || '') + '">'
        + '<img src="' + img + '">'
        + '<div class="song-info">'
        + '<h4>' + escapeHtml(song.title) + '</h4>'
        + '<p>' + escapeHtml(song.artist) + '</p>'
        + '</div>'
        + '<div class="song-actions">'
        + '<button class="song-like" title="Like">'
        + '<i class="fa-solid fa-heart"></i>'
        + '</button>'
        + '<i class="fa-solid fa-play"></i>'
        + '</div>'
        + '</div>';
}

search.addEventListener("keyup", () => {
    const value = (search.value || "").trim().toLowerCase();

    // If no query, show boxes and clear results
    if (!value) {
        boxes.forEach(box => box.style.display = "flex");
        resultsContainer.innerHTML = "";
        return;
    }

    // Hide the mood boxes when searching
    boxes.forEach(box => box.style.display = "none");

    // Find matching songs from SONG_DATA (try multiple fallbacks)
    const data = (typeof SONG_DATA !== 'undefined') ? SONG_DATA : (window.SONG_DATA || []);
    console.debug('Search query:', value, 'SONG_DATA length:', Array.isArray(data) ? data.length : 'not-array');
    let html = "";
    try {
        data.forEach(cat => {
            if (!cat || !Array.isArray(cat.songs)) return;
            cat.songs.forEach(song => {
                const title = (song.title || "").toLowerCase();
                const artist = (song.artist || "").toLowerCase();
                if (title.includes(value) || artist.includes(value)) {
                    html += renderSongResult(song);
                }
            });
        });
    } catch (err) {
        console.error('Error iterating SONG_DATA', err);
    }

    resultsContainer.innerHTML = html || '<p style="color:#999;">No songs found.</p>';
});
</script>

<script>
// Show songs for a clicked category box
function showCategorySongs(categoryName){
    const value = (categoryName || "").trim().toLowerCase();
    boxes.forEach(box => box.style.display = "none");
    const data = (typeof SONG_DATA !== 'undefined') ? SONG_DATA : (window.SONG_DATA || []);
    let html = '<div class="results-header">'
        + '<button id="backToCategories" class="modal-close">Back</button>'
        + '<h3>' + escapeHtml(categoryName) + '</h3>'
        + '</div>';
    let found = false;
    data.forEach(cat => {
        if (!cat || !cat.songs) return;
        const catName = (cat.category || "").toLowerCase();
        if (catName.includes(value) || value.includes(catName)){
            cat.songs.forEach(song => html += renderSongResult(song));
            found = true;
        }
    });
    if (!found) html += '<p style="color:#999;padding:0 20px;">No songs found for this category.</p>';
    resultsContainer.innerHTML = html;
    const backBtn = document.getElementById('backToCategories');
    if (backBtn) backBtn.addEventListener('click', ()=>{
        resultsContainer.innerHTML = '';
        boxes.forEach(box => box.style.display = 'flex');
    });
}

// Attach click handlers to category boxes
boxes.forEach(box => {
    box.addEventListener('click', () => {
        const name = box.innerText || box.textContent || '';
        showCategorySongs(name.trim());
    });
});
</script>

</body>

</html>