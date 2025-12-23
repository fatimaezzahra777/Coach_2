<?php 

$host = "localhost";
$db = "Coach_sportif";
$user = "root";
$pass = "Mfafyrca@4554";
$charset = "utf8mb4";

$dsn = "mysql:host=$host;dbname=$db;charset=$charset";
$option = [

];

try{
    $pdo = new PDO ($dsn, $user, $pass, $option);
    echo "conction réussi";
}catch(PDOExeption $e){
    echo "failed : ".$e->getMessage();
}

