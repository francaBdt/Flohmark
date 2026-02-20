<?php
// Starten der Session, um auf Benutzerdaten (wie den Namen) zugreifen zu können
session_start();

// Überprüfen, ob der Benutzer eingeloggt ist (indem wir schauen, ob 'vorname' in der Session gespeichert ist)
if(isset($_SESSION['vorname'])){
    
    // Einbinden der Datenbankverbindung ($pdo Variable wird verfügbar)
    require_once 'db.php'; 

    try {
        // SQL-Abfrage vorbereiten: "Hole alle Spalten (*) aus der Tabelle 'produkte' und sortiere sie nach 'erstellt_am' absteigend (neueste zuerst)"
        // Wir nutzen $pdo->query(), da wir keine Benutzereingaben in die Query einbauen müssen (keine SQL-Injection Gefahr hier)
        $stmt = $pdo->query("SELECT * FROM produkte ORDER BY erstellt_am DESC");
        
        // fetchAll() holt alle Ergebnisse der Abfrage auf einmal und speichert sie im Array $produkte
        $produkte = $stmt->fetchAll();

    } catch (PDOException $e) {
        // Fehlerbehandlung: Falls die Datenbankabfrage fehlschlägt (z.B. Tabelle existiert nicht), speichern wir die Fehlermeldung
        $error_msg = "Fehler beim Laden der Produkte: " . $e->getMessage();
    }
?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HAK Flohmarkt - Start</title>
    <!-- Einbinden des Stylesheets: Hier sind alle Klassen wie .product-card, .btn usw. definiert -->
    <link rel="stylesheet" href="style.css?v=<?= time(); ?>">
</head>
<body>

    <!-- Hauptcontainer für das Dashboard Layout: Zentriert den Inhalt und gibt maximale Breite -->
    <div class="dashboard-container">
        
        <!-- OBERER TEIL: Header mit Willkommensnachricht und dem Button -->
        <header style="text-align: center; margin-bottom: 40px;">
            
            <!-- Persönliche Begrüßung: Wir geben den Vornamen aus der Session sicher mit htmlspecialchars() aus -->
            <h1>Willkommen, <?= htmlspecialchars($_SESSION['vorname']) ?>!</h1>
            <p>Schön, dass du wieder da bist. Stöbere durch die Angebote oder verkaufe selbst etwas.</p>
            
            <!-- Container für die Buttons -->
            <div class="nav-buttons" style="margin-top: 20px;">
                <!-- Der Button, der zur 'Produkt erstellen' Seite führt -->
                <!-- Die Klasse 'btn' sorgt für das einheitliche Button-Design (Olivgrün, abgerundet) -->
                <a href="produktErstellen.php" class="btn">Produkt erstellen</a>
                <a href="produktBearbeiten.php" class="btn">Produkt Bearbeiten</a>
            </div>
        </header>

        <!-- UNTERER TEIL: Produktauflistung -->
        <section>
            <!-- Überschrift für den Produktbereich -->
            <h2 style="border-bottom: 2px solid var(--color-pink); padding-bottom: 10px; margin-bottom: 30px; color: var(--color-dark-red);">
                Aktuelle Angebote
            </h2>

            <!-- Falls ein Fehler bei der DB-Abfrage passierte, zeigen wir ihn hier an -->
            <?php if(isset($error_msg)): ?>
                <p style="color: red; text-align: center;"><?= $error_msg ?></p>
            <?php endif; ?>

            <!-- Das Grid (Gitter) Layout für die Produkte: Definiert in style.css als .product-grid -->
            <!-- Es sorgt dafür, dass die Karten responsive nebeneinander angezeigt werden -->
            <div class="product-grid">
                
                <!-- Wir prüfen, ob das Array $produkte nicht leer ist -->
                <?php if(!empty($produkte)): ?>
                    
                    <!-- foreach-Schleife: Wir gehen jedes Element im Array $produkte durch. Das aktuelle Element heißt in der Schleife $produkt -->
                    <?php foreach($produkte as $produkt): ?>
                        <a href="produktAnzeigen.php?id=<?= $produkt['id'] ?>">
                        <!-- Jedes Produkt bekommt seine eigene Karte (Box) -->
                        <div class="product-card">
                            
                            <!-- Bild-Bereich der Karte -->
                            <div class="product-image-container">
                                <!-- Wir prüfen, ob ein Pfad zum Foto in der DB steht UND ob die Datei wirklich existiert -->
                                <?php if(!empty($produkt['foto']) && file_exists($produkt['foto'])): ?>
                                    <!-- Das Bild anzeigen. WICHTIG: Immer htmlspecialchars bei Datenbank-Daten nutzen! -->
                                    <img src="<?= htmlspecialchars($produkt['foto']) ?>" alt="<?= htmlspecialchars($produkt['produktName']) ?>" class="product-image">
                                <?php else: ?>
                                    <!-- Falls kein Bild da ist, zeigen wir ein Platzhalter-Icon -->
                                    <span class="no-image">📷</span>
                                <?php endif; ?>
                            </div>

                            <!-- Informations-Bereich (Text) unter dem Bild -->
                            <div class="product-info">
                                <!-- Der Name des Produkts -->
                                <h3 class="product-title"><?= htmlspecialchars($produkt['produktName']) ?></h3>
                                
                                <!-- Der Preis: Wir formatieren ihn als Zahl mit 2 Kommastellen (number_format) -->
                                <div class="product-price">
                                    <?= number_format($produkt['preis'], 2, ',', '.') ?> €
                                </div>
                                
                                <!-- Zusatzinfos wie die verfügbare Menge -->
                                <div class="product-meta">
                                    <span>Menge: <?= htmlspecialchars($produkt['menge']) ?></span>
                                    <!-- Hier könnte man noch einen Button "Ansehen" einfügen -->
                                </div>
                            </div>

                        </div> <!-- Ende der product-card -->
                        </a>
                    <?php endforeach; ?> <!-- Ende der Schleife -->

                <?php else: ?>
                    <!-- Dieser Teil wird ausgeführt, wenn gar keine Produkte gefunden wurden (Array leer) -->
                    <p style="grid-column: 1 / -1; text-align: center; font-style: italic; color: #666;">
                        Noch keine Produkte vorhanden. Sei der Erste!
                    </p>
                <?php endif; ?>

            </div>
        </section>

    </div>

</body>
</html>

<?php
}else{
    // ELSE-Zweig: Wenn die Session-Variable 'vorname' NICHT gesetzt ist (User nicht eingeloggt)
    // Wir leiten den User zur Login-Seite um
    header("Location: login.php");
    exit; // Wichtig: Das Skript hier beenden, damit kein weiterer Code ausgeführt wird
}
?>
