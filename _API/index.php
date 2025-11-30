<?php
//ini_set("session.use_cookies", 0);
//ini_set("session.use_only_cookies", 0);
//ini_set("session.use_trans_sid", 1);
//ini_set("session.cache_limiter", "");
//session_start();
//session_cache_limiter(false);


require 'config.php';
require 'libraries/RedBeanPHP4_3_2/rb.php';
require 'libraries/Slim-2.6.2/Slim/Slim.php';
require 'libraries/PHPMailer/PHPMailerAutoload.php';
require 'libraries/store-validator/autoload.php';
require 'modules/XMI.php';
require 'modules/AppModules.php';

$app = new \Slim\Slim();
$app->config('debug', false);
$app->log->setEnabled(true);
$app->error(function(\Exception $e) use ($app) {
	$app->halt(500, $e->getMessage());
});
$app->notFound(function() use ($app) {
	$app->halt(404, '404 tidak ditemukan.');
});
$app->response->headers->set('Content-Type', 'application/json');

$app->hook('slim.before', 'AppModules::init_helpers');
$app->hook('slim.before', 'AppModules::init_models');
$app->hook('slim.before', 'AppModules::init_controllers');
$app->hook('slim.before', 'AppModules::init_routers');
//$app->hook('slim.before.dispatch', 'AppModules::prevent_unauthorized');

include 'tester.php';

$app->run();
//MyDebugging::serverLog();
//MyDebugging::serverRequest();

