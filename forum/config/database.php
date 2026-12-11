<?php
if (session_status() === PHP_SESSION_NONE) {
    session_set_cookie_params([
        'lifetime' => 86400,
        'path' => '/',
        'domain' => 'forum-resu.infinityfree.me',
        'secure' => true,
        'httponly' => true,
        'samesite' => 'Lax'
    ]);
    session_start();
}
require_once __DIR__ . '/../vendor/autoload.php';
$dotenv = Dotenv\Dotenv::createImmutable(__DIR__ . '/..');
$dotenv->load();
function getPDO(): PDO {
    $host='sql311.infinityfree.com';
    $dbname='if0_42814985_forum1';
    $user='if0_42814985';
    $password='Wewewe131313';
    $charset='utf8mb4';
    $dsn="mysql:host=$host;dbname=$dbname;charset=$charset;port=3306";
    $options=[
        PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES=>false,
    ];
    try{
        $pdo = new PDO($dsn,$user,$password,$options);
        $pdo->exec("SET time_zone = 'Europe/Paris'");
        return $pdo;
    }catch (PDOException $e){
        die('Erreur de connexion : '.$e->getMessage());
    }
}