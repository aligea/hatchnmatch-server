<?php
session_start();
//session_cache_limiter(false);
require '../config.php';
require '../libraries/class/izyredbean.php';
require '../libraries/Slim-2.6.2/Slim/Slim.php';
require '../modules/helpers/SecurityHelper.php';
include 'modules/DokuPayment.php';

$app = new \Slim\Slim();
$app->config('debug', false);
$app->log->setEnabled(false);
$app->error(function (\Exception $e) use ($app) {
    $app->halt(500, $e->getMessage());
});

$app->map('/payment-with-doku/verify', 'DokuPayment::verify')->via('GET', 'POST');
$app->map('/payment-with-doku/notify', 'DokuPayment::notify')->via('GET', 'POST');
$app->map('/payment-with-doku/redirect', 'DokuPayment::redirect')->via('GET', 'POST');
$app->map('/payment-with-doku/cancel', 'DokuPayment::cancel')->via('GET', 'POST');

$app->get('/checkbug', function(){
	$row_confirm = izy::getRow("SELECT CONVERT(SUBSTRING_INDEX(kode,'-',-1),UNSIGNED INTEGER) as last_counter  
			FROM tb_confirm
			WHERE kode LIKE 'DOKU-%'
			ORDER BY last_counter DESC
			LIMIT 1 ");
		$kode = sprintf("DOKU-%04d", $row_confirm['last_counter'] + 1);
		echo $kode;
});

$app->run();
