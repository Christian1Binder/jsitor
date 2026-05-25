<?php
/**
 * Database Connection using PDO
 */

$db_host = 'localhost';
$db_name = 'bjw_complaints';
$db_user = 'root';
$db_pass = '';
$db_charset = 'utf8mb4';

$dsn = "mysql:host=$db_host;dbname=$db_name;charset=$db_charset";
$options = [
    PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
    PDO::ATTR_DEFAULT_FETCH_MODE  => PDO::FETCH_ASSOC,
    PDO::ATTR_EMULATE_PREPARES   => false,
];

try {
     $pdo = new PDO($dsn, $db_user, $db_pass, $options);
} catch (\PDOException $e) {
     // In a production environment, you should log the error and show a generic message
     // throw new \PDOException($e->getMessage(), (int)$e->getCode());
     die("Datenbankverbindung fehlgeschlagen: " . $e->getMessage());
}
