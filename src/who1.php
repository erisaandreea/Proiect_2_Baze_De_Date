<?php
session_start();
include('connect1.php');

use MongoDB\BSON\ObjectId;

// Verificăm dacă utilizatorul este autentificat
if (!isset($_SESSION['user_id'])) {
    header('Location: get.php');
    exit;
}

$userId = $_SESSION['user_id'];

// Luăm datele utilizatorului din MongoDB
$filter = ['_id' => new ObjectId($userId)];
$query = new MongoDB\Driver\Query($filter);

$rows = $client->executeQuery("utilizatori.utilizatori", $query);
$userData = current($rows->toArray());

// Verificăm dacă utilizatorul a încărcat deja un fișier
$fileAlreadyUploaded = !empty($userData->artwork_filename);
?>

<!DOCTYPE HTML>
<html>
<head>
    <title>Arta ta - Galerie</title>
    <meta charset="utf-8" />
    <meta name="viewport" content="width=device-width, initial-scale=1, user-scalable=no" />
    <link rel="stylesheet" href="assets/css/main.css" />
</head>
<body>

    <!-- Sidebar -->
    <section id="sidebar">
        <div class="inner">
            <nav>
                <ul>
                    <li><a href="index.php">Start</a></li>
                    <li><a href="who.php">Galerie</a></li>
                    <li><a href="what.php">Scop</a></li>
                    <?php if (isset($_SESSION['user_id'])): ?>
                        <li><a href="contact.php">Contact</a></li>
                        <?php if ($_SESSION['rol'] == 'admin'): ?>
                            <li><a href="admin.php">Panou Admin</a></li>
                        <?php endif; ?>
                        <li><a href="logout_confirm.php">Delogare</a></li>
                    <?php else: ?>
                        <li><a href="get.php">Înregistrare / Login</a></li>
                    <?php endif; ?>
                </ul>
            </nav>
        </div>
    </section>

    <!-- Wrapper -->
    <div id="wrapper">

<?php
// Luăm imaginile din MongoDB
$query = new MongoDB\Driver\Query([], ['sort' => ['_id' => 1]]);
$rows = $client->executeQuery("utilizatori.imagini", $query);
$imagini = $rows->toArray();
?>

<section id="one" class="wrapper style2 spotlights">

<?php foreach ($imagini as $imagine) { ?>

<section>

<img src="uploads/gallery/<?php echo $imagine->imagine; ?>" 
alt="<?php echo htmlspecialchars($imagine->titlu); ?>" 
style="max-width: 30%; height: auto; display: block; margin: 0 auto;" />

<div class="content">
<div class="inner">

<h2><?php echo htmlspecialchars($imagine->titlu); ?></h2>

<p><?php echo htmlspecialchars($imagine->descriere); ?></p>

<ul class="actions">
<li>
<a href="<?php echo htmlspecialchars($imagine->link_pagina); ?>" class="button">
Learn more
</a>
</li>
</ul>

</div>
</div>

</section>

<?php } ?>

</section>

        <!-- Arta ta -->
        <section class="wrapper style3 fade-up">
            <div class="inner">
                <h2>Ai încărcat deja un fișier!</h2>
                <?php if ($fileAlreadyUploaded): ?>
                    <p>Ai încărcat următorul tablou:</p>
                    <img src="uploads/artwork/<?php echo $userData->artwork_filename; ?>" alt="Tabloul încărcat" style="max-width: 40%; height: auto;">
                    <p>Felicitări pentru că ai contribuit cu arta ta și mulțumim pentru colaborare. Te vom contacta curând.</p>
                <?php else: ?>
                    <p>Nu ai încărcat încă un fișier. Te poți întoarce la pagina principală pentru a încerca din nou.</p>
                <?php endif; ?>
            </div>
        </section>

    </div>

    <!-- Footer -->
    <footer id="footer">
        <div class="inner">
            <ul class="menu">
                <li>&copy; Untitled. All rights reserved.</li>
                <li>Design: <a href="https://www.instagram.com/cioco_art/" target="_blank">Erisa-Andreea</a></li>
            </ul>
        </div>
    </footer>

</body>
</html>