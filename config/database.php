
//Centraliza a configuração e criação da conexão PHP com o MySQL, utilizando PDO.
<?php
function getConnection(): PDO {
    $host = '127.0.0.1';
    $db   = 'petcare';
    $user = 'root';
    $pass = ''; // Ajuste conforme seu ambiente
    $charset = 'utf8mb4';

    $dsn = "mysql:host=$host;dbname=$db;charset=$charset";
    $options = [
        PDO::ATTR_ERRMODE            => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES   => false,
    ];

    return new PDO($dsn, $user, $pass, $options);
}