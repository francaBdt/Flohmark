<?php
session_start();
$message = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    $email= trim($_POST['email']);
    $passwort = $_POST['passwort'];

    //1. Unser aus der DB holen
    require_once('db.php');
    $stmt = $pdo->prepare("SELECT benutzerID, vorname, email, passwort FROM benutzer WHERE email = :email");
    $stmt->execute(['email' => $email]);

    $user = $stmt->fetch();
    if($user && password_verify($passwort, $user['passwort'])){
        if(password_needs_rehash($user['passwort'], PASSWORD_DEFAULT)){
            $newhlash = password_hash($passwort, PASSWORD_DEFAULT);

            //neuen Hash generieren
            $updateStmt = $pdo->prepare("UPDATE users SET passwort = :passwort WHERE benutzerID = :id");
            $updateStmt->execute([
                'passwort' => $newhash,
                'benutzerID' => $user['idbenutzerID']
            ]);
        }
        //session setzen (Schutz vor Session Fixation)
        session_regenerate_id(true);

        //die session mit daten füllen
        $_SESSION['benutzer_id'] = $user['benutzerID'];
        $_SESSION['vorname'] = $user['vorname'];
        $_SESSION['email'] = $user['email'];

        header("Location: index.php");
        //$message = "Erfolgreich eingeloggt! Hallo " . htmlspecialchars($user['vorname']) . "!";

    }else{
        $message = "Benutzername oder Paswort ist falsch.";
}
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hak Flohmarkt - Login</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="box">
            <img src="zusatz/logo.png" alt="Flohmarkt Logo" class="logo">
        </div>

        <div class="box">
            <h1>Auch wieder da?</h1>

            <p><?php echo $message ?></p>

            <form action="" method="post">

                <label for="email">Email</label>
                <input type="email" name="email" id="email" required>

                <label for="passwort">Passwort</label>
                <input type="password" name="passwort" id="passwort" required>

                <input type="submit" name="submit" value="Anmelden" class="submit-btn">

                <p>Noch kein Konto? Registriere dich <a href="registrieren.php">hier</a>.</p>
            </form>

        </div>
    </div>    
</body>
</html>