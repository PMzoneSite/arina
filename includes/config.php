<?php
$server = 'MySQL-8.4';
$user = 'root';
$pass = '';
$db = 'sharp';

$conn = mysqli_connect($server, $user, $pass, $db);
if(!$conn)
{
    die('Ошибка подключения к бд' . mysqli_connect_error());
}

?>