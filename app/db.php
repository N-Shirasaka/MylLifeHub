<?php

$host = getenv('DB_HOST') ?: 'db';
$dbname = getenv('DB_NAME') ?: 'mylifehub';
$user = getenv('DB_USER') ?: 'mylifehub_user';
$password = getenv('DB_PASSWORD');
$charset = 'utf8mb4'; 

$dsn = "mysql:host=$host;dbname=$dbname;charset=$charset";

try {
    $pdo = new PDO($dsn, $user, $password);

    $pdo->setAttribute(
        PDO::ATTR_ERRMODE,
        PDO::ERRMODE_EXCEPTION
    );


} catch (PDOException $e) {
    error_log($e->getMessage());
    throw $e;
}