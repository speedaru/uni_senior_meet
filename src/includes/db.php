<?php
$host = "sqledu.univ-eiffel.fr";
$port = "5432";
$db   = "iegor.taftai_db";
$user = "iegor.taftai";
$pass = 'raN9eQ)2J"1.';

try {
    $dsn = "pgsql:host=$host;port=$port;dbname=$db;user=$user;password=$pass";
    $pdo = new PDO($dsn);
    // activer les erreurs pour debug
    $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (PDOException $e) {
    die("Erreur de connexion : " . $e->getMessage());
}
?>
