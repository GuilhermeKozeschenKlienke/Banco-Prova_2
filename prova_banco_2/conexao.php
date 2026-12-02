<?php
// Conexão com o MySQL (usada por consultas.php)
function conectar(): PDO
{
    $host = 'localhost';
    $db   = 'health_analytics';
    $user = 'root';
    $pass = 'root';

    return new PDO("mysql:host=$host;dbname=$db;charset=utf8mb4", $user, $pass, [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
    ]);
}