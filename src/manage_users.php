<?php
session_start();
include('connect1.php');

// Verificăm dacă utilizatorul este autentificat și are rolul de admin
if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'admin') {
    header("Location: index.php");
    exit();
}

// Verificăm dacă s-a trimis formularul de editare a rolului
if ($_SERVER["REQUEST_METHOD"] == "POST" && isset($_POST['update_role'])) {

    foreach ($_POST['user_id'] as $key => $user_id) {

        $new_role = $_POST['new_role'][$key];

        $bulk = new MongoDB\Driver\BulkWrite;

        $bulk->update(
            ['_id' => new MongoDB\BSON\ObjectId($user_id)],
            ['$set' => ['rol' => $new_role]]
        );

        $client->executeBulkWrite("utilizatori.utilizatori", $bulk);
    }

    echo "<script>alert('Rolurile utilizatorilor au fost actualizate cu succes!'); window.location.href='manage_users.php';</script>";
}


// Ștergerea tabloului utilizatorului
if (isset($_GET['delete_artwork_id'])) {

    $delete_id = $_GET['delete_artwork_id'];

    $filter = ['_id' => new MongoDB\BSON\ObjectId($delete_id)];
    $query = new MongoDB\Driver\Query($filter);

    $rows = $client->executeQuery("utilizatori.utilizatori", $query);
    $user = current($rows->toArray());

    if ($user && $user->artwork_filename) {

        $file_path = 'uploads/artwork/' . $user->artwork_filename;

        if (file_exists($file_path)) {
            unlink($file_path);
        }

        $bulk = new MongoDB\Driver\BulkWrite;

        $bulk->update(
            ['_id' => new MongoDB\BSON\ObjectId($delete_id)],
            ['$set' => ['artwork_filename' => null]]
        );

        $client->executeBulkWrite("utilizatori.utilizatori", $bulk);

        echo "<script>alert('Tabloul utilizatorului a fost șters cu succes!'); window.location.href='manage_users.php';</script>";
    }
}


// Ștergerea utilizatorului
if (isset($_GET['delete_id'])) {

    $delete_id = $_GET['delete_id'];

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->delete(
        ['_id' => new MongoDB\BSON\ObjectId($delete_id)]
    );

    $client->executeBulkWrite("utilizatori.utilizatori", $bulk);

    echo "<script>alert('Utilizatorul a fost șters cu succes!'); window.location.href='manage_users.php';</script>";
}


// Preluăm utilizatorii
$query = new MongoDB\Driver\Query([]);
$rows = $client->executeQuery("utilizatori.utilizatori", $query);
$users = $rows->toArray();

?>

<!DOCTYPE HTML>
<html>
<head>
    <title>Gestionare Utilizatori - Admin</title>
    <link rel="stylesheet" href="assets/css/main.css" />
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/4.7.0/css/font-awesome.min.css">
    <noscript><link rel="stylesheet" href="assets/css/noscript.css" /></noscript>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">

    <style>
        .small-button {
            padding: 5px 10px;
            font-size: 12px;
            margin: 3px;
        }
        .button-container {
            margin-top: 20px;
            text-align: center;
        }
    </style>
</head>

<body class="is-preload">

<section id="sidebar">
<div class="inner">
<nav>
<ul>
<li><a href="index.php">Start</a></li>
<li><a href="who.php">Galerie</a></li>
<li><a href="what.php">Scop</a></li>
<li><a href="contact.php">Contact</a></li>
<li><a href="admin.php">Panou Admin</a></li>
<li><a href="logout_confirm.php">Delogare</a></li>
</ul>
</nav>
</div>
</section>


<div id="wrapper">

<section id="intro" class="wrapper style1 fullscreen fade-up">
<div class="inner">
<h1>Gestionare Utilizatori</h1>
<p>Vizualizați și editați utilizatorii înregistrați pe site.</p>
</div>
</section>


<section id="admin-content" class="wrapper style2 fade-up">
<div class="inner">

<h2>Utilizatori Activ</h2>

<form method="POST" action="manage_users.php">

<table>

<thead>
<tr>
<th>ID</th>
<th>Nume</th>
<th>Email</th>
<th>Rol</th>
<th>Tablou</th>
<th>Acțiuni</th>
</tr>
</thead>

<tbody>

<?php

if (count($users) > 0) {

foreach ($users as $row) {

$id = (string)$row->_id;

echo "<tr>

<td>
<input type='hidden' name='user_id[]' value='{$id}'>
{$id}
</td>

<td>{$row->nume}</td>

<td>{$row->email}</td>

<td>

<select name='new_role[]'>

<option value='user'".($row->rol=='user'?' selected':'').">user</option>

<option value='admin'".($row->rol=='admin'?' selected':'').">admin</option>

</select>

</td>

<td>" .
($row->artwork_filename ?
"<img src='uploads/artwork/{$row->artwork_filename}' alt='Poza utilizatorului' style='width: 100px;'>" :
"Nu există poză")
. "</td>

<td class='action-buttons'>

".($row->artwork_filename ?
"<a href='manage_users.php?delete_artwork_id={$id}' class='button small-button' onclick='return confirm(\"Sigur vrei să ștergi tabloul?\")'>Șterge T</a>"
:"")."

<a href='manage_users.php?delete_id={$id}' class='button small-button' onclick='return confirm(\"Sigur vrei să ștergi acest utilizator?\")'>Șterge U</a>

</td>

</tr>";

}

}
else {

echo "<tr><td colspan='6'>Nu există utilizatori înregistrați.</td></tr>";

}

?>

</tbody>

</table>


<div class="button-container">
<button type="submit" name="update_role" class="button small-button">
Salvează Modificările
</button>
</div>

</form>

</div>
</section>

</div>


<footer id="footer" class="wrapper style1-alt">
<div class="inner">
<ul class="menu">
<li>&copy; Untitled. All rights reserved.</li>
<li>Design: <a href="https://www.instagram.com/cioco_art/" target="_blank">Erisa-Andreea</a></li>
<li><a href="https://www.facebook.com/erisaandreea.cumparatu" class="fa fa-facebook" target="_blank"></a></li>
<li><a href="https://www.instagram.com/erisaandreea/" class="fa fa-instagram" target="_blank"></a></li>
<li><a href="https://www.facebook.com/sharer/" class="fa fa-thumbs-up" target="_blank"></a></li>
<li><a href="https://www.facebook.com/sharer/" class="fa fa-share-alt" target="_blank"></a></li>
</ul>
</div>
</footer>


<script src="assets/js/jquery.min.js"></script>
<script src="assets/js/jquery.scrollex.min.js"></script>
<script src="assets/js/jquery.scrolly.min.js"></script>
<script src="assets/js/browser.min.js"></script>
<script src="assets/js/breakpoints.min.js"></script>
<script src="assets/js/util.js"></script>
<script src="assets/js/main.js"></script>

</body>
</html>