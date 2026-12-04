<?php
$host     = 'localhost';
$db_name  = 'battlefight';
$login    = 'root';
$password = '';

define('DB_PREFIXE', ''); // ex. 'bf_' si tes tables ont un préfixe

try {
    $bdd = new PDO('mysql:host='.$host.';dbname='.$db_name.';charset=utf8', $login, $password);
    $bdd->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
} catch (Exception $e) {
    die('Erreur : ' . $e->getMessage());
}