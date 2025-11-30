<?php
$myvar1 = filter_var($_POST['egg'], FILTER_SANITIZE_STRING);
$url = 'http://10multi.azurewebsites.net/_dev/API/__bacaneg.php';
$myvars = 'egg=' . $myvar1;

$ch = curl_init($url);
curl_setopt($ch, CURLOPT_POST, 1);
curl_setopt($ch, CURLOPT_POSTFIELDS, $myvars);
curl_setopt($ch, CURLOPT_FOLLOWLOCATION, 1);
curl_setopt($ch, CURLOPT_HEADER, 0);
curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);

$response = curl_exec($ch);

echo $response;
