<?php
session_start();
include('connect1.php');

if (isset($_SESSION['user_id'])) {

    $bulk = new MongoDB\Driver\BulkWrite;

    $bulk->update(
        ['_id' => new MongoDB\BSON\ObjectId($_SESSION['user_id'])],
        ['$set' => ['remember_token' => null]]
    );

    $client->executeBulkWrite("utilizatori.utilizatori", $bulk);
}

session_unset();
session_destroy();

setcookie('remember_token', '', time() - 3600, '/');

// Ștergem cookie-urile
setcookie('username', '', time() - 3600, '/');
setcookie('user_id', '', time() - 3600, '/');

// Redirecționăm utilizatorul la pagina principală
header("Location: index.php");
exit();
?>