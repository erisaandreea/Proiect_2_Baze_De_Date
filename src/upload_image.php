<?php
session_start();
include('connect1.php');

use MongoDB\BSON\ObjectId;
use MongoDB\BSON\UTCDateTime;

if (!isset($_SESSION['user_id']) || $_SESSION['rol'] != 'admin') {
    header("Location: index.php");
    exit();
}

$uploadSuccess = false;
$uploadErrors = [];

$uploadDir = "Tablouri/";

// ------------------------------
// UPLOAD IMAGINE
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_image'])) {

    $titlu = $_POST['titlu'];
    $descriere = $_POST['descriere'];
    $link_pagina = $_POST['link_pagina'];

    if (isset($_FILES['imagine']) && $_FILES['imagine']['error'] === 0) {

        $allowed = ['jpg','jpeg','png','webp'];
        $fileName = basename($_FILES['imagine']['name']);
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (!in_array($fileExt, $allowed)) {
            $uploadErrors[] = "Fișierul trebuie să fie JPG, PNG sau WEBP.";
        }

        if ($_FILES['imagine']['size'] > 5 * 1024 * 1024) {
            $uploadErrors[] = "Imaginea este prea mare. Maxim 5MB.";
        }

        if (empty($uploadErrors)) {

            $filePath = $uploadDir . $fileName;

            if (move_uploaded_file($_FILES['imagine']['tmp_name'], $filePath)) {

                $bulk = new MongoDB\Driver\BulkWrite;

                $bulk->insert([
                    'titlu' => $titlu,
                    'descriere' => $descriere,
                    'imagine' => "./Tablouri/" . $fileName,
                    'link_pagina' => $link_pagina,
                    'data_adaugare' => new UTCDateTime()
                ]);

                $client->executeBulkWrite('utilizatori.imagini', $bulk);

                $uploadSuccess = true;

            } else {
                $uploadErrors[] = "Eroare la încărcarea imaginii.";
            }
        }

    } else {
        $uploadErrors[] = "Selectează o imagine.";
    }
}


// ------------------------------
// EDITARE IMAGINE
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['edit_image'])) {

    $id = $_POST['id'];
    $titlu = $_POST['titlu'];
    $descriere = $_POST['descriere'];
    $link_pagina = $_POST['link_pagina'];

    $updateData = [
        'titlu' => $titlu,
        'descriere' => $descriere,
        'link_pagina' => $link_pagina
    ];

    if (isset($_FILES['imagine']) && $_FILES['imagine']['error'] === 0) {

        $allowed = ['jpg','jpeg','png','webp'];
        $fileName = basename($_FILES['imagine']['name']);
        $fileExt = strtolower(pathinfo($fileName, PATHINFO_EXTENSION));

        if (in_array($fileExt, $allowed)) {

            $filter = ['_id' => new ObjectId($id)];
            $query = new MongoDB\Driver\Query($filter);
            $rows = $client->executeQuery("utilizatori.imagini", $query);
            $image = current($rows->toArray());

            if ($image && file_exists(str_replace("./","",$image->imagine))) {
                unlink(str_replace("./","",$image->imagine));
            }

            $filePath = $uploadDir . $fileName;

            move_uploaded_file($_FILES['imagine']['tmp_name'], $filePath);

            $updateData['imagine'] = "./Tablouri/" . $fileName;
        }
    }

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->update(
        ['_id' => new ObjectId($id)],
        ['$set' => $updateData]
    );

    $client->executeBulkWrite('utilizatori.imagini', $bulk);

    $uploadSuccess = true;
}


// ------------------------------
// STERGERE IMAGINE
// ------------------------------
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['delete_image'])) {

    $id = $_POST['id'];

    $filter = ['_id' => new ObjectId($id)];
    $query = new MongoDB\Driver\Query($filter);
    $rows = $client->executeQuery("utilizatori.imagini", $query);
    $image = current($rows->toArray());

    if ($image && file_exists(str_replace("./","",$image->imagine))) {
        unlink(str_replace("./","",$image->imagine));
    }

    $bulk = new MongoDB\Driver\BulkWrite;
    $bulk->delete(['_id' => new ObjectId($id)]);

    $client->executeBulkWrite('utilizatori.imagini', $bulk);

    $uploadSuccess = true;
}


// ------------------------------
// CITIRE IMAGINI
// ------------------------------
$query = new MongoDB\Driver\Query([]);
$rows = $client->executeQuery("utilizatori.imagini", $query);
$result = $rows->toArray();

?>

<!DOCTYPE HTML>
<html>
<head>
<title>Admin - Încărcare și Editare Imagini</title>
<link rel="stylesheet" href="assets/css/main.css" />
<meta charset="UTF-8">
<meta name="viewport" content="width=device-width, initial-scale=1.0">
</head>

<body>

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

<section class="wrapper style1 fullscreen fade-up">
<div class="inner">

<h1>Adaugă sau Editează Imagini</h1>

<?php if ($uploadSuccess): ?>
<p><strong style="color:green;">Operațiunea a fost realizată cu succes!</strong></p>
<?php endif; ?>

<?php if (!empty($uploadErrors)): ?>
<ul style="color:red;">
<?php foreach ($uploadErrors as $error): ?>
<li><?= htmlspecialchars($error) ?></li>
<?php endforeach; ?>
</ul>
<?php endif; ?>


<form method="POST" enctype="multipart/form-data">

<h2>Adăugați o Imagine Nouă</h2>

<div class="field">
<label for="titlu">Titlu</label>
<input type="text" name="titlu" required>
</div>

<div class="field">
<label for="descriere">Descriere</label>
<textarea name="descriere" rows="4" required></textarea>
</div>

<div class="field">
<label for="link_pagina">Link Pagina</label>
<input type="text" name="link_pagina" required>
</div>

<div class="field">
<label for="imagine">Imagine</label>
<input type="file" name="imagine" accept="image/*" required>
</div>

<input type="submit" name="add_image" value="Încarcă Imagine" class="button primary" />

</form>


<h2>Editează Imaginile Existente</h2>

<table>

<thead>
<tr>
<th>Titlu</th>
<th>Descriere</th>
<th>Imagine</th>
<th>Link Pagina</th>
<th>Acțiuni</th>
</tr>
</thead>

<tbody>

<?php foreach ($result as $image): ?>

<tr>

<form method="POST" enctype="multipart/form-data">

<td>
<input type="text" name="titlu" value="<?= htmlspecialchars($image->titlu) ?>" required>
</td>

<td>
<textarea name="descriere" rows="4" required><?= htmlspecialchars($image->descriere) ?></textarea>
</td>

<td>

<img src="<?= $image->imagine ?>" width="100">
<br>

<input type="file" name="imagine">

</td>

<td>
<input type="text" name="link_pagina" value="<?= htmlspecialchars($image->link_pagina) ?>" required>
</td>

<td>

<input type="hidden" name="id" value="<?= $image->_id ?>">

<input type="submit" name="edit_image" value="Actualizează" class="button primary" />

<br><br>

<input type="submit"
name="delete_image"
value="Șterge"
class="button"
onclick="return confirm('Sigur vrei să ștergi această imagine?');">

</td>

</form>

</tr>

<?php endforeach; ?>

</tbody>

</table>

</div>
</section>

</div>

</body>
</html>
