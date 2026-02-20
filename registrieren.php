<?php
$message='';

//Prüfen, ob Button geklickt wurde und Daten vorhanden sind
if($_SERVER['REQUEST_METHOD'] === 'POST'){
    $vorname = trim($_POST['vorname']);
    $nachname = trim($_POST['nachname']);
    $klasse = trim($_POST['klasse']);
    $email = trim($_POST['email']);
    $passwort = $_POST['passwort']; //franca123
    $passwort2 = $_POST['passwort2'];

    //Serverseitige Validierung
    if(!empty($vorname) && !empty($nachname)&& !empty($klasse)&& !empty($email)&& !empty($passwort)){
        if($passwort === $passwort2){

            //1. Passwort hashen
            //PASSWORD_DEFAULT nutzt aktuell strärksten Algorythmen der PHP-Version
            $passwortHash = password_hash($passwort, PASSWORD_DEFAULT);

            //2. In der DB speichern
            require_once('db.php');
            try {
                $sql = "INSERT INTO benutzer(vorname, nachname, klasse, email,passwort) 
                        VALUES( :vorname, :nachname, :klasse, :email, :passwort)";
                $stmt = $pdo->prepare($sql);
                if($stmt->execute(['vorname' => $vorname,
                                    'nachname' => $nachname,
                                    'klasse' => $klasse, 
                                    'email' => $email,
                                    'passwort' => $passwortHash])){
                    //$message= "Registrierung erfolgreich! <a href=\"login.php\">Zum Login</a>";
                    header("Location: login.php");
                }
            } catch (PDOException $e) {
                if($e->getCode() == 230000){//Code für Duplicated Entry
                    $message = "Daten sind bereits im System";
                }else{
                    $message= "Es ist ein Fehler beim Registrieren aufgetreten. Bitte versuche es erneut.";
                }
            }//endtry
        }else{
            $message= "Die Passwörter sind nicht gleich";
        }//endif Passwort vergleich
    }else{
        $message= "Die Daten wurden nicht übermittelt";
    }//endif empty
}//endif $_Post


?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Hak Flohmarkt - Registrieren</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>
    <div class="container">
        <div class="box">
            <img src="zusatz/logo.png" alt="Flohmarkt Logo" class="logo">
        </div>
        <div class="box">
            <h1>Willkommen bei unserem Flohmarkt</h1>

            <!--Fehlermeldung
            Gibt es Fehlermeldung?
            Dann: ?= $message so wie echo -->
            <?php if($message):?><p><?=  $message ?></p><?php endif; ?>

            <form action="" method="post">

                <label for="vorname">Vorname</label>
                <input type="text" name="vorname" id="vorname" required>

                <label for="nachname">Nachname</label>
                <input type="text" name="nachname" id="nachname" required>

                <label for="klasse">Klasse</label>
                <select name="klasse" id="klasse">
                    <option value="1AK">1AK</option>
                    <option value="1BK">1BK</option>
                    <option value="2AK">2AK</option>
                    <option value="2BK">2BK</option>
                    <option value="3AK">3AK</option>
                    <option value="3BK">3BK</option>
                    <option value="4AK">4AK</option>
                    <option value="4BK">4BK</option>
                    <option value="5AK">5AK</option>
                    <option value="5BK">5BK</option>
                </select>

                <label for="email">Email</label>
                <input type="email" name="email" id="email" required>

                <label for="passwort">Passwort</label>
                <input type="password" name="passwort" id="passwort" required>

                <label for="passwort2">Passwort wiederholen</label>
                <input type="password" name="passwort2" id="passwort2" required>

                <input type="submit" name="submit" value="Registrieren">
            </form>
            <p>Du hast bereits ein Konto? Melde dich <a href="login.php">hier</a> an.</p>

        </div>
    </div>
</body>
</html>