<?php
require 'connect.php';

if (isset($_POST['add'])) {


    $movieName = $_POST['movieName'];
    $genre = $_POST['genre'];
    $userID = $_POST['userID'];
    $rating = $_POST['rating'];


    // Insert movie
    $query = "INSERT INTO movies (movieName, genre)
            VALUES (:movieName, :genre)";


    $stmt = $pdo->prepare($query);


    $stmt->execute([
        ':movieName' => $movieName,
        ':genre' => $genre
    ]);


    // Get the newly generated movie ID
    $movieID = $pdo->lastInsertId();


    // Insert rating
    $query = "INSERT INTO ratings (userID, movieID, rating)
            VALUES (:userID, :movieID, :rating)";


    $stmt = $pdo->prepare($query);


    $stmt->execute([
        ':userID' => $userID,
        ':movieID' => $movieID,
        ':rating' => $rating
    ]);






    header("Location: index.php");
    exit();
}
    $sql = "SELECT
            movies.movieID,
            movies.movieName,
            movies.genre,
            ratings.userID,
            ratings.rating
        FROM movies
        LEFT JOIN ratings
        ON movies.movieID = ratings.movieID
        ORDER BY movies.movieID";


$stmt = $pdo->prepare($sql);
$stmt->execute();


$movies = $stmt->fetchAll();

?>
<!DOCTYPE html>
<html>
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Revision</title>
</head>
<body>
<h1>movie rating app</h1>
<form method= "POST">

<label>Movie Name:</label>
<input type="text" name="movieName">

<label>Genre:</label>
<input type="text" name="genre">


<label>Rating:</label>
<input type="number" min="1" max="10" name="rating">

<label>User ID:</label>
        <input type="number" name="userID" required>


<button type="submit" name= "add">Add Movie</button>


</form>
<table border="1">
        <tr>
            <th>Movie ID</th>
            <th>Movie Name</th>
            <th>Genre</th>
            <th>User ID</th>
            <th>Rating</th>


            <th>Action:Edit</th>


            <th>Action:Delete</th>
        </tr>

<table border="1">
        <tr>
            <th>Movie ID</th>
            <th>Movie Name</th>
            <th>Genre</th>
            <th>User ID</th>
            <th>Rating</th>

            <th>Action:Edit</th>


            <th>Action:Delete</th>
       
        </tr>
             <?php foreach ($movies as $movie) { ?>
            <tr>
                <td><?= htmlspecialchars($movie['movieID']) ?></td>
                <td><?= htmlspecialchars($movie['movieName']) ?></td>
                <td><?= htmlspecialchars($movie['genre']) ?></td>
                <td><?= htmlspecialchars($movie['userID'] ?? '-') ?></td>
                <td><?= htmlspecialchars($movie['rating'] ?? '-') ?></td>
                <th>Action:Edit</th>


            <th>Action:Delete</th>



                <td>
                    <a href="edit.php?id=<?= $movie['movieID'] ?>">Edit</a>
                </td>


                <td>
                    <form method="POST" action="delete.php">
                        <input type="hidden" name="movieID"
                            value="<?= $movie['movieID'] ?>">


                        <button type="submit" name="deleteMovie">Delete</button>
                    </form>
                </td>
            </tr>

        <?php } ?>
        </table>
</body>
</html>
