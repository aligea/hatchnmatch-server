<?php
class DokuPayment{
	static function verify(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		//-- parameter sent 
		$request->params('TRANSIDMERCHANT');
		$request->params('AMOUNT');
		$request->params('STOREID');
		$request->params('WORDS');

		//-- cek siapa yang melakukan request, harus dengan ip myshortcat si doku '103.10.128.11'
		if($_SERVER['REMOTE_ADDR'] != '103.10.128.11'){
			//self::alert_injection($request->params('TRANSIDMERCHANT'));
			//echo 'Stop';
			//return;
		}

		//-- cek store id nya valid gak ..
		if($_SESSION['config']['doku']['storeid'] != $request->params('STOREID')){
			//echo 'Stop';
			//return;
		}

		//-- check words WORDS = sha1 ( AMOUNT + Shared Key + TRANSIDMERCHANT )
		$WORDS = SecurityHelper::encrypt_doku_payment(
			$request->params('AMOUNT'), 
			$request->params('TRANSIDMERCHANT')
		);
		if($WORDS != $request->params('WORDS')){
			//echo 'Stop';
			//return;
		}
		
		//-- ambil/tarik data faktur dari db
		$row = izy::exec("SELECT id, nofak, grandtotal
			FROM tb_headtrans 
			WHERE nofak=?", 
			array($request->params('TRANSIDMERCHANT')));
		$headtrans = (object) $row;


		//-- cek faktur valid gak
		if($headtrans->nofak != $request->params('TRANSIDMERCHANT')){
			//echo 'Stop';
			//return;
		}

		//-- cek total pembayaran harus sama
		if(intval($headtrans->grandtotal) != intval($request->params('AMOUNT'))){
			//echo 'Stop';
			//return;
		}
		
		//-- cek gak boleh sampe bayar 2x
		//$dokupayment = self::fetch_log($headtrans);
		if($dokupayment->trxstatus != 'Requested'){
			//echo 'Stop';
			//return;
		}

		//-- jika semua validasi sudah ok maka masukin update log pembayaran verified
		$dokupayment->starttime_waitingresponse = date('Y-m-d H:i:s');
		$dokupayment->trxstatus = 'Verified';
		//izy::store($dokupayment);
		echo 'Continue';
	}

	static function notify(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		//-- parameter sent, // IP address of Myshortcart(doku) $_SERVER[‘REMOTE_ADDR’]; =‘103.10.128.11
		$request->params('TRANSIDMERCHANT');
		$request->params('AMOUNT');
		$request->params('RESULT');

		//-- cek siapa yang melakukan request, harus dengan ip myshortcat si doku '103.10.128.11'
		if($_SERVER['REMOTE_ADDR'] != '103.10.128.11'){
			self::alert_injection($request->params('TRANSIDMERCHANT'));
			echo 'Stop';
			return;
		}

		//-- ambil/tarik data faktur dari db
		$row = izy::exec("SELECT id, nofak, grandtotal
			FROM tb_headtrans 
			WHERE nofak=?", 
			array($request->params('TRANSIDMERCHANT')));
		$headtrans = (object) $row;

		//-- cek faktur valid gak
		if($headtrans->nofak != $request->params('TRANSIDMERCHANT')){
			echo 'Stop';
			return;
		}

		//-- cek total pembayaran harus sama
		if(intval($headtrans->grandtotal) != intval($request->params('AMOUNT'))){
			echo 'Stop';
			return;
		}

		//-- cek gak boleh sampe bayar 2x
		$dokupayment = self::fetch_log($headtrans);
		if($dokupayment->trxstatus != 'Verified'){
			echo 'Stop';
			return;
		}

		//-- cek rentang waktu respon akses verify ke notify gak boleh terlalu lama, kasi waktu 1 jam. jika lebih dari itu maka ulang dari awal aja (verifiy)
		$verified_time = strtotime($dokupayment->starttime_waitingresponse);
		$notified_time = time();
		if(($verified_time + (3600)) < $notified_time){
			echo 'Stop';
			return;
		}

		//-- jika semua validasi sudah ok maka update log pembayaran success
		$dokupayment->starttime_waitingresponse = date('Y-m-d H:i:s');
		$dokupayment->trxstatus = $request->params('RESULT');
		//izy::store($dokupayment);

		//-- kirim email notifikasi bahwa sudah dilakukan pembayaran, ke customer
		//-- kirim email notifikasi bahwa sudah dilakukan pembayaran, ke webmaster
		//-- kirim email notifikasi bahwa sudah dilakukan pembayaran, ke agen

		echo 'Continue';
	}

	static function redirect(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		//-- parameter
		$request->params('TRANSIDMERCHANT');
		$request->params('STATUSCODE');
		$request->params('TRANSDATE');
		$request->params('PTYPE');
		$request->params('AMOUNT');
		$request->params('RESULT');
		$request->params('EXTRAINFO');

		//-- cek siapa yang melakukan request, harus dengan ip myshortcat si doku '103.10.128.11'
		if($_SERVER['REMOTE_ADDR'] != '103.10.128.11'){
			self::alert_injection($request->params('TRANSIDMERCHANT'));
			//echo 'Stop';
			return;
		}

		//-- ambil/tarik data faktur dari db
		$row = izy::exec("SELECT id, nofak, grandtotal
			FROM tb_headtrans 
			WHERE nofak=?", 
			array($request->params('TRANSIDMERCHANT')));
		$headtrans = (object) $row;

		//-- cek faktur valid gak
		if($headtrans->nofak != $request->params('TRANSIDMERCHANT')){
			//echo 'Stop';
			return;
		}

		//-- tarik log pembayaran doku
		$dokupayment = self::fetch_log($headtrans);

		//-- jika transaksi gagal maka, balikan status menjadi Requested, biar bisa balik ke proses notify
		if($request->params('STATUSCODE') != '00' && $request->params('RESULT') != 'SUCCESS'){
			$dokupayment->trxstatus = $request->params('RESULT');
			$dokupayment->statuscode = $request->params('STATUSCODE');
			izy::store($dokupayment);

			return;
		}

		//-- update tb_doku_payment sesuai dengan parameter
		$dokupayment->trxstatus = $request->params('RESULT');
		$dokupayment->statuscode = $request->params('STATUSCODE');
		$dokupayment->transdate = $request->params('TRANSDATE');
		$dokupayment->ptype = $request->params('PTYPE');
		$dokupayment->result = $request->params('RESULT');
		$dokupayment->extrainfo = $request->params('EXTRAINFO');
		izy::store($dokupayment);


		//-- insert satu row baru di tb_confirm;catatan sistem pembayaran customer punya sistem bawaan kita 
		self::insert_confirmed_payment();

		//echo 'Continue';
	}

	static function cancel(){
		//-- balikkan status
		//-- redirect ke invoice - member area
		$app = \Slim\Slim::getInstance();
		$app->redirect(baseurl . '/customer/invoice.html');
	}

	static function alert_injection($nofak){
		$injectiondoku = izy::dispense('tb_doku_injection');
		$injectiondoku->nofak = $nofak;
		$injectiondoku->ip_address = $_SERVER['REMOTE_ADDR'];
		$injectiondoku->dtime = date('Y-m-d H:i:s');
		$injectiondoku->info = json_encode($_SERVER);
		izy::store($injectiondoku);

		return mail('it@mjsolusindo.com', 'DOKU-Injection Payment '.date('Y-m-d H:i:s'), "
			Nofak : $injectiondoku->nofak ; $injectiondoku->info
			");
	}

	static function fetch_log($headtrans){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		$check_row = izy::getRow("SELECT id 
			FROM tb_doku_payment
			WHERE nofak=?", array($headtrans->nofak));
		$doku = izy::load('tb_doku_payment', $check_row['id']);
		if(!$doku->id){
			$doku->nofak = $headtrans->nofak;
			$doku->totalammount = $headtrans->grandtotal;
			$doku->storeid = $_SESSION['config']['doku']['storeid'];
			$doku->hashed_key = $request->params('WORDS');
			$doku->starttime_waitingresponse = date('Y-m-d H:i:s');
			$doku->trxstatus = 'Requested';
			izy::store($doku);
		}

		return $doku;
	}

	static function sent_payment_notification_to_customer(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		$request->params('TRANSIDMERCHANT');
		$request->params('AMOUNT');
		$request->params('RESULT');
	}

	static function sent_payment_notification_to_webmaster(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		$request->params('TRANSIDMERCHANT');
		$request->params('AMOUNT');
		$request->params('RESULT');
	}

	static function sent_payment_notification_to_agen(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		$request->params('TRANSIDMERCHANT');
		$request->params('AMOUNT');
		$request->params('RESULT');
	}
	
	static function insert_confirmed_payment(){
		$app = \Slim\Slim::getInstance();
		$request = $app->request();

		//-- parameter
		$request->params('TRANSIDMERCHANT');
		$request->params('STATUSCODE');
		$request->params('TRANSDATE');
		$request->params('PTYPE');
		$request->params('AMOUNT');
		$request->params('RESULT');
		$request->params('EXTRAINFO');

		//-- ambil data akun doku webmaster
		$row_bank = izy::getRow("SELECT id
			FROM tb_bank 
			WHERE jenis = 'doku'
			ORDER BY id DESC
		");
		$bank = (object)$row_bank;

		//-- ambil data faktur
		$headtrans = izy::findOne('tb_headtrans', 
			"nofak=?", 
			array($request->params('TRANSIDMERCHANT')) 
		);

		//-- ambil data customer
		//$customer = izy::findOne('tb_customer', "email=?", array($headtrans->email));

		//-- generate kode confirmasi pembayaran
		$row_confirm = izy::getRow("SELECT CONVERT(SUBSTRING_INDEX(kode,'-',-1),UNSIGNED INTEGER) as last_counter  
			FROM tb_confirm
			WHERE kode LIKE 'DOKU-%'
			ORDER BY last_counter DESC
			LIMIT 1 ");

		$confirm = izy::dispense('tb_confirm');
		$confirm->kode = sprintf("DOKU-%02d", $row_confirm['last_counter'] + 1);
		$confirm->email = $headtrans->email;
		$confirm->name = $confirm->kode;
		$confirm->no_rekening = $confirm->kode;
		$confirm->bank = $confirm->kode;
		$confirm->inv_no = $request->params('TRANSIDMERCHANT');
		$confirm->tanggal = $request->params('TRANSDATE');
		$confirm->total = $request->params('AMOUNT');
		$confirm->keterangan = $request->params('PTYPE');
		$confirm->status = 1;
		$confirm->bank_tujuan = $bank->id;
		$confirm->referensi = $request->params('EXTRAINFO');

		izy::store($confirm);
	}


}
?>