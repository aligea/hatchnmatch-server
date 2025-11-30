<?php
// Allow from any origin
if (isset($_SERVER['HTTP_ORIGIN'])) {
    header("Access-Control-Allow-Origin: {$_SERVER['HTTP_ORIGIN']}");
    header('Access-Control-Allow-Credentials: true');
    header('Access-Control-Max-Age: 86400');    // cache for 1 day
}
// Access-Control headers are received during OPTIONS requests
if ($_SERVER['REQUEST_METHOD'] == 'OPTIONS') {

    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_METHOD']))
        header("Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS");         

    if (isset($_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']))
        header("Access-Control-Allow-Headers: {$_SERVER['HTTP_ACCESS_CONTROL_REQUEST_HEADERS']}");

}
//-- setting config server
header("Access-Control-Allow-Origin: *");
error_reporting(E_ALL ^ E_NOTICE);
//error_reporting(0);
date_default_timezone_set('Asia/Jakarta');
//date_default_timezone_set('Europe/Amsterdam');
session_start();

ini_set('max_input_time', '180');
ini_set('memory_limit', '2048M');
ini_set('max_execution_time', '180');
ini_set('safe_mode', 1);

$_SESSION['mode'] = 'development';

//-- setting variabel global
//-- tulis nama server local = http://localhost/namafolder ; server http://namadomain.com
define('basepath', dirname(__FILE__));
define('baseurl', 'http://hatchmarket.id/order');
define('baseurlroot', 'http://hatchmarket.id');

define('BASEPATH', basepath);

/*
 define('dbserver', 'hatchmarket.southeastasia.cloudapp.azure.com');
define('dbname', 'dbhatcher');
define('dbuser', 'hatcher');
define('dbpassword', 'oh0pilS6opCBB4M5');
 */

define('dbserver', 'hatchmarket.southeastasia.cloudapp.azure.com');
define('dbname', 'dbhatcher');
define('dbuser', 'mysqluser');
define('dbpassword', 'LMIJdb1Mk1juZgdd');

define('clientDateFormat', 'F d, Y H:i:s');
define('serverDateFormat', 'Y-m-d H:i:s');

define('endpoint', 'http://207.46.234.140/API');

//-- koneksi mysqli
function mysqliConnection() {
    $koneksidb = new mysqli(dbserver, dbuser, dbpassword, dbname);
    if ($koneksidb->connect_errno > 0) {
        die($koneksidb->connect_error);
    }
    return $koneksidb;
}

//-- PDO
function pdoConnection() {
    $dbhost = dbserver;
    $dbuser = dbuser;
    $dbpass = dbpassword;
    $dbname = dbname;
    $dbh = new PDO("mysql:host=$dbhost;dbname=$dbname", $dbuser, $dbpass);
    $dbh->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
    return $dbh;
}

?>