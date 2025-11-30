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

error_reporting(E_ALL);

 $message = file_get_contents(BASEPATH ."/modules/models/redeemmessage.html");
  
  
        $to = 'alibangungea@gmail.com';
        $subject = "Hatcher Redeem Data";
    $test =     XMI::SendMail($to, $subject, $message);

	//var_dump($test);
	
	
	

	