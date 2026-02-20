<?php
session_start();
$targetDir = "uploads/";
$message = '';

if($_SERVER['REQUEST_METHOD']==='POST'){
    
    $produkt = trim($_POST['produkt']);
    $beschreibung = trim($_POST['beschreibung']);
    $preis = trim($_POST['preis']);
    $menge = trim($_POST['menge']);
    $kategorie = trim($_POST['kategorie']); 
    $ort = trim($_POST['ort']);

    if(!empty($produkt) && !empty($beschreibung) && !empty($preis) && !empty($menge) && !empty($kategorie) && !empty($ort)){

        if($kategorie === 'schule'){
            $kategorieID = 1;
        }elseif($kategorie === 'unterhaltung'){
            $kategorieID = 2;
        }elseif($kategorie === 'kleidung'){
            $kategorieID = 3;
        }elseif($kategorie === 'elektronik'){
            $kategorieID = 4;
        }elseif($kategorie === 'sonstiges'){
            $kategorieID = 5;
        }

        $benutzer = $_SESSION['benutzer_id'];

        require_once('db.php');

        try {

            if (isset($_FILES['foto'])) {
                $error = $_FILES['foto']['error'];
                //Prüfen welcher Fehler aufgetreten ist
                if($error === UPLOAD_ERR_NO_FILE){
                    echo "Keine neue Datei hochgeladen";
                }elseif($error !== UPLOAD_ERR_OK){
                    echo "Es ist eine Fehler aufgetreten. Fehlercode: " + $error;
                }else{
                    //Alles OK, Upload verarbeiten
                    //1. Schritt - Dateiinfos in Variablen speichern
                    $file = $_FILES['foto'];

                    //2.Schritt - Dateigröße prüfen (z.B. 2 MB -> genau 1024*1024)
                    if($file['size'] > 2000000){
                        die("Die Datei ist zu groß");
                    }

                    //3. echten MINE-Type überprüfen (SICHERHEIT!!!)
                    $finfo = new finfo(FILEINFO_MIME_TYPE);
                    $mineType = $finfo->file($file['tmp_name']);
                    $allowTypes = ['image/jpeg', 'image/png'];
                    if(!in_array($mineType, $allowTypes)){
                        die("Ungültiger Dateityp");
                    }

                    //4. Datei ermitteln um neuen Namen generieren
                    //verhindert das Überschreiben und Ausführen von bösen Skripten
                    
                    $extension = pathinfo($file['name'], PATHINFO_EXTENSION);//Filtern der Dateiendung aus dem Dateinamen
                    $newName = uniqid('upload_', true) . "." .$extension;                      //Dateiname + Dateiendung
                    $destination = $targetDir . $newName;

                    //5. Datei von temp-Ordner ins Zielverzeichnis
                    //Datei unter tmp_name in Temp_ordner des Servers suchen und im Target 
                    //Ordner am Server mit dem gewünschten Namen abspeichern
                    if(move_uploaded_file($file['tmp_name'],$destination)){
                        $message = "Dateiupload erforgreich";
                    }else{
                        $message = "Fehler beim Verschieben der Datei";
                    }
                }
            }

            $stmt = $pdo->prepare('INSERT INTO produkte (benutzerID_fk, kategorieID_fk, produktName, beschreibung, preis, menge, ort, foto) 
                                    VALUES (:benutzerID, :kategorieID, :produkt, :beschreibung, :preis, :menge, :ort, :foto)');

            $stmt->bindParam(':benutzerID', $benutzer);
            $stmt->bindParam(':kategorieID', $kategorieID);
            $stmt->bindParam(':produkt', $produkt);
            $stmt->bindParam(':beschreibung', $beschreibung);
            $stmt->bindParam(':preis', $preis);
            $stmt->bindParam(':menge', $menge);
            $stmt->bindParam(':ort', $ort);
            $stmt->bindParam(':foto', $destination);

            $stmt->execute();

            $message= 'Produkt ist in der Datenbank gespeichert';

        } catch (PDOException $e) {
            $message = 'Fehler beim Laden in die Datenbank';
        }
    }else{
        $message = 'Fehler beim Übermitteln der Daten';
    }
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HAK Flohmarkt - Produkt erstellen</title>
    <link rel="stylesheet" href="style.css">
</head>
<body>

    <div class="container">
        <div class="box">
            <img src="zusatz/logo.png" alt="Flohmarkt Logo" class="logo">
        </div>

        <div class="box">

            <form action="" method="post" enctype="multipart/form-data">
                <a href="index.php">Zurück zur Startseite</a>
                <h1>Produkt erstellen</h1>
                <p><?php echo $message; ?></p>
                <div class="form-group file-upload-group">
                    <label class="section-label">Produktbild</label>
                    <div class="file-upload-wrapper">
                        <label for="foto" class="file-upload-box">
                            <span class="upload-icon">📷</span>
                            <span class="upload-text">Bild auswählen</span>
                        </label>
                        <input type="file" name="foto" id="foto" class="file-input-hidden" required>
                    </div>
                </div>

                <div class="form-group">
                    <label for="produkt">Produktname</label><br>
                    <input type="text" name="produkt" id="produkt" required placeholder="z.B. Altes Fahrrad">
                </div>

                <div class="form-group">
                    <label for="beschreibung">Beschreibung</label><br>
                    <textarea name="beschreibung" id="beschreibung" required rows="3" placeholder="Beschreibe dein Produkt..."></textarea>
                </div>

                <div class="form-row">
                    <div class="form-group half-width">
                        <label for="preis">Preis (€)</label><br>
                        <input type="number" name="preis" id="preis" step="0.50" required placeholder="0.00">
                    </div>

                    <div class="form-group half-width">
                        <label for="menge">Menge</label><br>
                        <input type="number" name="menge" id="menge" required placeholder="1">
                    </div>
                </div>

                <div class="form-group">
                    <label for="kategorie">Kategorie</label><br>
                    <select name="kategorie" id="kategorie" required>
                        <option value="" disabled selected>Bitte wählen...</option>
                        <option value="schule">Schule</option>
                        <option value="unterhaltung">Unterhaltung</option>
                        <option value="kleidung">Kleidung</option>
                        <option value="elektronik">Elektronik</option>
                        <option value="sonstiges">Sonstiges</option>
                    </select>
                </div>

                <div class="form-group">
                    <label for="ort">Abholort</label><br>
                    <input type="text" name="ort" id="ort" required placeholder="z.B. Aula">
                </div>

                <div class="form-actions">
                    <input type="submit" name="submit" id="submit" value="Produkt erstellen" class="btn-submit">
                </div>
                
            </form>
        </div>
    </div>
    
</body>
</html>