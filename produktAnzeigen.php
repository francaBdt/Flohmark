<?php
session_start();
$message = '';

    $id = $_GET['id'];

    try {
        $stmt = $pdo->prepare("SELECT * FROM produkte WHERE id = ?");
        $stmt->execute([$id]);
        $produkt = $stmt->fetch();
    } catch (PDOException $e) {
        $message = 'Fehler bei der Datenbank';
    }



?>

<!DOCTYPE html>
<html lang="de">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>HAK Spittal</title>
</head>
<body>
    <h1>Produkt</h1>
    
</body>
</html>