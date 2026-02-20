<?php
session_start();

// Validierung: Ist der Benutzer eingeloggt?
if(!isset($_SESSION['benutzer_id'])){
    header("Location: login.php");
    exit;
}

require_once 'db.php';

$message = '';
$error = '';
$current_view = 'list'; // 'list' oder 'edit'

// =================================================================
// 1. LOGIK: LÖSCHEN
// =================================================================
if(isset($_GET['delete'])) {
    $delete_id = $_GET['delete'];
    
    // Prüfen, ob das Produkt wirklich dem User gehört
    $stmt = $pdo->prepare("SELECT produktID FROM produkte WHERE produktID = :id AND benutzerID_fk = :uid");
    $stmt->execute(['id' => $delete_id, 'uid' => $_SESSION['benutzer_id']]);
    
    if($stmt->fetch()){
        // Gehört dem User -> Löschen
        // Optional: Auch das Bild vom Server löschen (hier der Einfachheit halber nur DB)
        $delStmt = $pdo->prepare("DELETE FROM produkte WHERE produktID = :id");
        if($delStmt->execute(['id' => $delete_id])){
            $message = "Produkt erfolgreich gelöscht.";
        } else {
            $error = "Fehler beim Löschen.";
        }
    } else {
        $error = "Zugriff verweigert oder Produkt nicht gefunden.";
    }
}

// =================================================================
// 2. LOGIK: ÄNDERN (UPDATE)
// =================================================================
if($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['action']) && $_POST['action'] === 'update') {
    $id = $_POST['produkt_id'];
    
    // Daten aus Formular
    $produktName = trim($_POST['produkt']);
    $beschreibung = trim($_POST['beschreibung']);
    $preis = trim($_POST['preis']);
    $menge = trim($_POST['menge']);
    $kategorie = trim($_POST['kategorie']);
    $ort = trim($_POST['ort']);
    
    // Kategorie Mapping (wie bei Erstellen)
    $kategorieID = 5; // Default Sonstiges
    $cats = ['schule'=>1, 'unterhaltung'=>2, 'kleidung'=>3, 'elektronik'=>4, 'sonstiges'=>5];
    if(isset($cats[$kategorie])) $kategorieID = $cats[$kategorie];

    // Bild-Upload (Optional: Nur wenn neues Bild gewählt)
    $fotoSql = ""; 
    $params = [
        'pname' => $produktName,
        'desc' => $beschreibung,
        'preis' => $preis,
        'menge' => $menge,
        'kat' => $kategorieID,
        'ort' => $ort,
        'pid' => $id,
        'uid' => $_SESSION['benutzer_id']
    ];

    if (isset($_FILES['foto']) && $_FILES['foto']['error'] === UPLOAD_ERR_OK) {
        $file = $_FILES['foto'];
        // Validierung (Größe, Typ...) - stark vereinfacht übernommen
        $extension = pathinfo($file['name'], PATHINFO_EXTENSION);
        $newName = uniqid('upload_', true) . "." .$extension;
        $destination = "uploads/" . $newName;
        
        if(move_uploaded_file($file['tmp_name'], $destination)){
            $fotoSql = ", foto = :foto";
            $params['foto'] = $destination;
        }
    }

    // Update schreiben
    $sql = "UPDATE produkte SET 
            produktName = :pname, 
            beschreibung = :desc, 
            preis = :preis, 
            menge = :menge, 
            kategorieID_fk = :kat, 
            ort = :ort 
            $fotoSql
            WHERE produktID = :pid AND benutzerID_fk = :uid";

    $stmt = $pdo->prepare($sql);
    if($stmt->execute($params)){
        $message = "Produkt erfolgreich aktualisiert.";
        $current_view = 'list'; // Zurück zur Liste
    } else {
        $error = "Fehler beim Speichern.";
        $current_view = 'edit'; // Bleib im Formular
    }
}


// =================================================================
// 3. LOGIK: VIEW BESTIMMEN (EDIT vs LIST)
// =================================================================

// Wenn "Bearbeiten" geklickt wurde
if(isset($_GET['edit'])){
    $edit_id = $_GET['edit'];
    // Produkt laden
    $stmt = $pdo->prepare("SELECT * FROM produkte WHERE produktID = :id AND benutzerID_fk = :uid");
    $stmt->execute(['id' => $edit_id, 'uid' => $_SESSION['benutzer_id']]);
    $editProduct = $stmt->fetch();

    if($editProduct){
        $current_view = 'edit';
    } else {
        $error = "Produkt nicht gefunden.";
    }
}

// Wenn wir NICHT im Edit Modus sind, laden wir die Liste
$userProducts = [];
if($current_view === 'list'){
    $stmt = $pdo->prepare("SELECT * FROM produkte WHERE benutzerID_fk = :uid ORDER BY erstellt_am DESC");
    $stmt->execute(['uid' => $_SESSION['benutzer_id']]);
    $userProducts = $stmt->fetchAll();
}

?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Meine Produkte verwalten</title>
    <link rel="stylesheet" href="style.css?v=<?= time(); ?>">
</head>
<body>
    
    <div class="dashboard-container">
        
        <!-- Header -->
        <header style="text-align: center; margin-bottom: 30px;">
            <h1>Meine Produkte verwalten</h1>
            <div class="nav-buttons">
                <a href="index.php" class="btn">Zurück zur Startseite</a>
                <?php if($current_view === 'edit'): ?>
                    <a href="produktBearbeiten.php" class="btn" style="background-color: #666;">Zurück zur Liste</a>
                <?php endif; ?>
            </div>
        </header>

        <!-- Nachrichten -->
        <?php if($message): ?>
            <p style="color: green; text-align: center; font-weight: bold;"><?= $message ?></p>
        <?php endif; ?>
        <?php if($error): ?>
            <p style="color: red; text-align: center; font-weight: bold;"><?= $error ?></p>
        <?php endif; ?>


        <!-- VIEW: EDIT FORMULAR -->
        <?php if($current_view === 'edit'): ?>
            <div class="box" style="margin: 0 auto; max-width: 800px;">
                <form action="produktBearbeiten.php" method="post" enctype="multipart/form-data">
                    <input type="hidden" name="action" value="update">
                    <input type="hidden" name="produkt_id" value="<?= $editProduct['produktID'] ?>">

                    <h2>Produkt bearbeiten</h2>

                    <!-- Bild Vorschau -->
                    <div class="form-group" style="text-align:center;">
                        <?php if(!empty($editProduct['foto'])): ?>
                            <img src="<?= $editProduct['foto'] ?>" alt="Aktuelles Bild" style="height: 150px; border-radius: 4px;">
                            <p><small>Aktuelles Bild</small></p>
                        <?php endif; ?>
                        
                        <label class="section-label">Neues Bild hochladen (optional)</label>
                        <div class="file-upload-wrapper">
                             <!-- Reuse simple file input for now or custom class -->
                             <input type="file" name="foto" id="foto">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="produkt">Produktname</label>
                        <input type="text" name="produkt" id="produkt" required value="<?= htmlspecialchars($editProduct['produktName']) ?>">
                    </div>

                    <div class="form-group">
                        <label for="beschreibung">Beschreibung</label>
                        <textarea name="beschreibung" id="beschreibung" required rows="5"><?= htmlspecialchars($editProduct['beschreibung']) ?></textarea>
                    </div>

                    <div class="form-row">
                        <div class="form-group half-width">
                            <label for="preis">Preis (€)</label>
                            <input type="number" name="preis" id="preis" step="0.50" required value="<?= $editProduct['preis'] ?>">
                        </div>
                        <div class="form-group half-width">
                            <label for="menge">Menge</label>
                            <input type="number" name="menge" id="menge" required value="<?= $editProduct['menge'] ?>">
                        </div>
                    </div>

                    <div class="form-group">
                        <label for="kategorie">Kategorie</label>
                        <select name="kategorie" id="kategorie" required>
                            <!-- Einfache Logik, um die richtige Option zu wählen -->
                            <?php 
                                $cats = [1=>'schule', 2=>'unterhaltung', 3=>'kleidung', 4=>'elektronik', 5=>'sonstiges'];
                                $currentCat = isset($cats[$editProduct['kategorieID_fk']]) ? $cats[$editProduct['kategorieID_fk']] : '';
                            ?>
                            <option value="schule" <?= $currentCat=='schule'?'selected':'' ?>>Schule</option>
                            <option value="unterhaltung" <?= $currentCat=='unterhaltung'?'selected':'' ?>>Unterhaltung</option>
                            <option value="kleidung" <?= $currentCat=='kleidung'?'selected':'' ?>>Kleidung</option>
                            <option value="elektronik" <?= $currentCat=='elektronik'?'selected':'' ?>>Elektronik</option>
                            <option value="sonstiges" <?= $currentCat=='sonstiges'?'selected':'' ?>>Sonstiges</option>
                        </select>
                    </div>

                    <div class="form-group">
                        <label for="ort">Abholort</label>
                        <input type="text" name="ort" id="ort" required value="<?= htmlspecialchars($editProduct['ort']) ?>">
                    </div>

                    <div class="form-actions">
                        <input type="submit" value="Speichern" class="btn">
                    </div>
                </form>
            </div>

        <!-- VIEW: LISTE -->
        <?php else: ?>
            
            <div class="product-grid">
                <?php if(empty($userProducts)): ?>
                    <p style="text-align: center; color: #666;">Du hast noch keine Produkte erstellt.</p>
                <?php else: ?>
                    <?php foreach($userProducts as $produkt): ?>
                        <div class="product-card">
                            
                            <!-- Bild -->
                            <div class="product-image-container">
                                <?php if(!empty($produkt['foto']) && file_exists($produkt['foto'])): ?>
                                    <img src="<?= htmlspecialchars($produkt['foto']) ?>" class="product-image">
                                <?php else: ?>
                                    <span class="no-image">📷</span>
                                <?php endif; ?>
                            </div>

                            <!-- Infos -->
                            <div class="product-info">
                                <h3 class="product-title"><?= htmlspecialchars($produkt['produktName']) ?></h3>
                                <div class="product-price"><?= number_format($produkt['preis'], 2, ',', '.') ?> €</div>
                                
                                <div class="product-meta">
                                    <span><?= htmlspecialchars($produkt['menge']) ?> Stück</span>
                                </div>

                                <!-- AKTIONEN: Bearbeiten & Löschen -->
                                <div class="product-card-actions" style="margin-top: 20px; border-top: 1px solid #eee; padding-top: 15px;">
                                    
                                    <a href="produktBearbeiten.php?edit=<?= $produkt['produktID'] ?>" 
                                       class="btn-small">
                                       Bearbeiten
                                    </a>
                                    
                                    <a href="produktBearbeiten.php?delete=<?= $produkt['produktID'] ?>" 
                                       class="btn-danger"
                                       onclick="return confirm('Möchtest du dieses Produkt wirklich löschen?');">
                                       Löschen
                                    </a>

                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>

        <?php endif; // End View Switch ?>

    </div>

</body>
</html>