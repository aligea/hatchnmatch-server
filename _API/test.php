<?php
//ini_set("session.use_cookies", 0);
//ini_set("session.use_only_cookies", 0);
//ini_set("session.use_trans_sid", 1);
//ini_set("session.cache_limiter", "");
session_start();
//session_cache_limiter(false);

require 'config.php';
require 'libraries/RedBeanPHP4_3_2/rb.php';
require 'libraries/Slim-2.6.2/Slim/Slim.php';
require 'libraries/PHPMailer/PHPMailerAutoload.php';
require 'modules/XMI.php';
require 'modules/AppModules.php';


class MyDebugging {
	static function serverLog(){
		$filepath = basepath .'/debug.txt';
		
		$text = date('Y-m-d H:i:s') . ' | ' . json_encode($_SERVER);
		$myfile = file_put_contents($filepath, $text.PHP_EOL , FILE_APPEND);
		
		//$myfile = fopen($filepath, "a+") or die("Unable to open file!");
		//fwrite($myfile, $text.PHP_EOL);
		//fclose($myfile);
	}
}

//MyDebugging::serverLog();