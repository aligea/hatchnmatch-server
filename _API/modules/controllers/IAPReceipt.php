<?php

class IAPReceipt {
	
	public static function writeReceipt($isvalidate) {
		
		$filepath = basepath .'/receipt.txt';
		
		file_put_contents($filepath, $isvalidate , FILE_APPEND);
		
		
	}
}

?>