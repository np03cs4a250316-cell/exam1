<?php
require 'connect.php'; // must create a PDO object called $pdo

$pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);

$error = '';

if (isset($_POST['add'])) {
    $movieName = trim($_POST['movieName'] ?? '');
    $genre     = trim($_POST['genre'] ?? '');
    $userID    = filter_input(INPUT_POST, 'userID', FILTER_VALIDATE_INT);
    $rating    = filter_input(INPUT_POST, 'rating', FILTER_VALIDATE_INT, [
        'options' => ['min_range' => 1, 'max_range' => 10]
    ]);

    if ($movieName === '' || $genre === '' || !$userID || !$rating) {
        $error = 'Please fill in every field. Rating must be from 1 to 10.';
    } else {
        try {
            // Save both rows or neither
            $pdo->beginTransaction();

            $stmt = $pdo->prepare(
                "INSERT INTO movies (movieName, genre)
                 VALUES (:movieName, :genre)"
            );
            $stmt->execute([
                ':movieName' => $movieName,
                ':genre'     => $genre
            ]);

            $movieID = $pdo->lastInsertId();

            $stmt = $pdo->prepare(
                "INSERT INTO ratings (userID, movieID, rating)
                 VALUES (:userID, :movieID, :rating)"
            );
            $stmt->execute([
                ':userID'  => $userID,
                ':movieID' => $movieID,
                ':rating'  => $rating
            ]);

            $pdo->commit();

            header("Location: index.php");
            exit();
        } catch (PDOException $e) {
            if ($pdo->inTransaction()) {
                $pdo->rollBack();
            }
            error_log($e->getMessage());
            $error = 'Could not save the movie. Check that the User ID exists.';
        }
    }
}

// Fetch movies with their ratings for the table
$movies = $pdo->query(
    "SELECT m.movieID, m.movieName, m.genre, r.userID, r.rating
     FROM movies m
     LEFT JOIN ratings r ON r.movieID = m.movieID
     ORDER BY m.movieID"
)->fetchAll(PDO::FETCH_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Revision</title>
    <link href="https://fonts.googleapis.com/css2?family=Limelight&family=Figtree:wght@400;600&display=swap" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; min-height: 100vh; padding: 40px 16px; color: #f6f1ff; font-family: Figtree, sans-serif;
               background: radial-gradient(circle at 50% -10%, #6b2d8f, #1b0f33 55%, #0d0a1f) fixed; }
        main { max-width: 940px; margin: auto; }
        h1 { font-family: Limelight, serif; font-weight: 400; text-align: center; font-size: clamp(2.2rem, 8vw, 4.2rem); margin: 0 0 32px; color: #ffd873;
             text-shadow: 0 0 12px #ff9d3c, 0 0 36px #ff4f8b; }
        form { display: grid; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); gap: 18px; padding: 28px; border-radius: 20px;
               background: rgba(255,255,255,.07); border: 1px solid rgba(255,255,255,.18); backdrop-filter: blur(10px); }
        label { display: block; font-weight: 600; margin-bottom: 7px; }
        input { width: 100%; padding: 12px 14px; font: inherit; color: #fff; background: rgba(0,0,0,.3); border: 1px solid #6d5a94; border-radius: 10px; }
        input:focus, button:focus-visible { outline: 3px solid #ffd873; }
        button { grid-column: 1 / -1; padding: 14px; font: inherit; font-weight: 700; color: #220b25; border: 0; border-radius: 10px; cursor: pointer;
                 background: linear-gradient(90deg, #ffd873, #ff7a9c); }
        button:hover { filter: brightness(1.1); box-shadow: 0 0 24px #ff7a9c; }
        .error { background: #ffe1e6; color: #8a1030; padding: 12px 16px; border-radius: 10px; }
        .grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(230px, 1fr)); gap: 22px; margin-top: 36px; }
        .card { background: #fff7e8; color: #2a1836; border-radius: 16px; overflow: hidden; transition: transform .2s; }
        .card:hover { transform: translateY(-5px) rotate(-1deg); }
        .card header { padding: 20px; background: linear-gradient(135deg, #ff5f8f, #ffb45c); overflow-wrap: anywhere; }
        .card h2 { margin: 0 0 6px; font-size: 1.35rem; }
        .info { padding: 16px 20px; border-top: 4px dashed #1b0f33; }
        .stars { color: #e08a00; letter-spacing: 1px; }
        .stars span { color: #d8cbb8; }
        .info p { margin: 6px 0 0; font-size: .9rem; }
        .empty { text-align: center; margin-top: 36px; }
        @media (prefers-reduced-motion: reduce) { .card { transition: none; } }
    </style>
</head>
<body>
<main>
    <h1>Movie Rating App</h1>

    <?php if ($error !== '') { ?>
        <p class="error"><?= htmlspecialchars($error) ?></p>
    <?php } ?>

    <form method="POST" action="index.php">
        <div>
            <label for="movieName">Movie Name:</label>
        <input type="text" id="movieName" name="movieName" required>
        </div>

        <div>
            <label for="genre">Genre:</label>
        <input type="text" id="genre" name="genre" required>
        </div>

        <div>
            <label for="userID">User ID:</label>
        <input type="number" id="userID" name="userID" min="1" required>
        </div>

        <div>
            <label for="rating">Rating:</label>
        <input type="number" id="rating" name="rating" min="1" max="10" required>
        </div>

        <button type="submit" name="add">Add Movie</button>
    </form>

    <?php if (!$movies) { ?>
        <p class="empty">No movies yet. Add your first one with the form.</p>
    <?php } ?>

    <div class="grid">
        <?php foreach ($movies as $movie) { $stars = (int) ($movie['rating'] ?? 0); ?>
            <article class="card">
                <header>
                    <h2><?= htmlspecialchars($movie['movieName']) ?></h2>
                    <?= htmlspecialchars($movie['genre']) ?>
                </header>
                <div class="info">
                    <div class="stars" aria-hidden="true"><?= str_repeat('★', max(0, min(10, $stars))) ?><span><?= str_repeat('★', max(0, 10 - $stars)) ?></span></div>
                    <p>Rating: <?= $stars ? $stars . '/10' : 'not rated' ?></p>
                    <p>Movie ID: <?= htmlspecialchars((string) $movie['movieID']) ?>, User ID: <?= htmlspecialchars((string) ($movie['userID'] ?? '-')) ?></p>
                </div>
            </article>
        <?php } ?>
    </div>
</main>
</body>
</html>
