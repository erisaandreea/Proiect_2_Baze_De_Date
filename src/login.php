<?php
session_start();
include('connect1.php');

if ($_SERVER["REQUEST_METHOD"] == "POST") {

    $nume = trim($_POST['nume']);
    $email = trim($_POST['email']);
    $password = $_POST['password'];
    $recaptcha_response = $_POST['g-recaptcha-response'];

    if (!$nume || !$email || !$password) {
        header("Location: get.php?error=" . urlencode("Completează toate câmpurile."));
        exit();
    }

    $recaptcha_secret = "6LcqFiIrAAAAAJ4ndiFp04IFH1lRdEw75eQazGkj";

    if (!$recaptcha_response) {
        header("Location: get.php?error=" . urlencode("Completează verificarea CAPTCHA."));
        exit();
    }

    $url = "https://www.google.com/recaptcha/api/siteverify?secret={$recaptcha_secret}&response={$recaptcha_response}";
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $url);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
    $response = curl_exec($ch);
    curl_close($ch);

    $captcha = json_decode($response);

    if (!$captcha->success) {
        header("Location: get.php?error=" . urlencode("Verificarea reCAPTCHA a eșuat."));
        exit();
    }

    // ------------------------------
    // CAUTARE USER IN MONGODB
    // ------------------------------

    $filter = ['email' => $email];
    $query = new MongoDB\Driver\Query($filter);

    $rows = $client->executeQuery("utilizatori.utilizatori", $query);
    $user = current($rows->toArray());

    if ($user) {

        // VERIFICARE PAROLA
        if (password_verify($password, $user->parola)) {

            $_SESSION['user_id'] = (string)$user->_id;
            $_SESSION['email'] = $user->email;
            $_SESSION['nume'] = $user->nume;
            $_SESSION['rol'] = $user->rol;

            // remember me
            if (isset($_POST['rememberMe'])) {

                $remember_token = bin2hex(random_bytes(16));

                $bulk = new MongoDB\Driver\BulkWrite;
                $bulk->update(
                    ['email' => $email],
                    ['$set' => ['remember_token' => $remember_token]]
                );

                $client->executeBulkWrite("utilizatori.utilizatori", $bulk);

                setcookie("remember_token", $remember_token, time() + (30*24*60*60), "/");
            }

            if ($user->rol == 'admin') {
                header("Location: admin.php");
            } else {
                header("Location: pagina1.php");
            }

            exit();

        } else {

            header("Location: get.php?error=" . urlencode("Parola este greșită."));
            exit();

        }

    } else {

        // ------------------------------
        // CREARE CONT NOU
        // ------------------------------

        $passwordHashed = password_hash($password, PASSWORD_DEFAULT);

        $document = [
            'nume' => $nume,
            'email' => $email,
            'parola' => $passwordHashed,
            'rol' => 'user',
            'remember_token' => null,
            'artwork_filename' => null
        ];

        $bulk = new MongoDB\Driver\BulkWrite;
        $insertedId = $bulk->insert($document);

        $client->executeBulkWrite("utilizatori.utilizatori", $bulk);

        $_SESSION['user_id'] = (string)$insertedId;
        $_SESSION['email'] = $email;
        $_SESSION['nume'] = $nume;
        $_SESSION['rol'] = 'user';

        if (isset($_POST['rememberMe'])) {

            $remember_token = bin2hex(random_bytes(16));

            $bulk = new MongoDB\Driver\BulkWrite;
            $bulk->update(
                ['email' => $email],
                ['$set' => ['remember_token' => $remember_token]]
            );

            $client->executeBulkWrite("utilizatori.utilizatori", $bulk);

            setcookie("remember_token", $remember_token, time() + (30*24*60*60), "/");
        }

        header("Location: pagina1.php");
        exit();
    }
}
?>