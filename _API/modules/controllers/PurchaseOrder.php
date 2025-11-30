<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

class PurchaseOrder {

    static function testAccount() {
        $pid = 19;
        $player = XMI::load('player', $pid);

        $output = $player->export();

        echo json_encode($output);
    }

    static function generateTransId($playerId) {
        $row = XMI::getRow("SELECT transid FROM basket ORDER BY id DESC LIMIT 1");
        $playerRow = XMI::getRow("SELECT username FROM player WHERE id=?", array($playerId));

        $lastNum = 0;
        if ($row['transid'] != '') {
            $parts = explode('_', $row['transid']);
            $lastNum = intval($parts[1]);
        }
        $num = $lastNum + 1;
        $initial = substr($playerRow['username'], 0, 4);
        $transId = strtoupper($initial) . '_' . sprintf("%04s", $num);

        return $transId;
    }

    static function addItemToBasket() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $pid = XMI::identifyRequest();

        $prodServ = new Product_Service();
        $product = $prodServ->getProduct($request->params('sku'));

        //-- ambil data terakhir si player melakukan transaksi
        $lasttrans = XMI::getRow("SELECT * FROM basket WHERE player_id=? LIMIT 1", array($pid));

        $basket = XMI::dispense('basket');
        $basket->transdate = date(serverDateFormat);
        $basket->player_id = $pid;
        $basket->product_sku = $request->params('sku');
        $basket->sessid = md5(XMI::key() . strtotime($basket->transdate));
        $basket->status = 0;
        $basket->paymentchannel = $request->params('paymentmethod');
        $basket->client_ip = myDoku::getipaddress();
        $basket->transid = self::generateTransId($basket->player_id);
        $basket->subtotal = intval($product->price);
        $basket->service_charge = 2000;
        $basket->grandtotal = $basket->subtotal + $basket->service_charge;
        $basket->product_name = $product->name;
        $basket->dvalue = $product->value;

        $basket->cust_name = $lasttrans['cust_name'];
        $basket->cust_email = $lasttrans['cust_email'];
        $basket->cust_mphone = $lasttrans['cust_mphone'];

        $insertId = XMI::store($basket);

        $output = array();
        if (intval($insertId) > 0) {
            $output = $basket->export();
        }

        echo json_encode($output);
    }

    static function fetchBasket() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();
        
        //myDoku::serverLog();

        $basketsess = $request->params('basket');
        $rowBasket = XMI::getRow("SELECT * FROM basket WHERE sessid = ?", array($basketsess));
        $player = XMI::getRow("SELECT username, diamonds, coins FROM player WHERE id =? ", array($rowBasket['player_id']));

        $lasttrans = XMI::getRow("SELECT * FROM basket WHERE player_id = ? AND sessid != ? ORDER BY id DESC LIMIT 1", array($rowBasket['player_id'], $basketsess));
        $account = array(
            "name" => $lasttrans['cust_name'],
            "phone" => $lasttrans['cust_mphone'],
            "email" => $lasttrans['cust_email']
        );

        $output = array(
            'basket' => $rowBasket,
            'player' => $player,
            'account' => $account
        );

        echo json_encode($output);
    }

    static function updateBasket() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $transid = $request->params('transid');
        $basket = XMI::findOne('basket', 'transid=?', array($transid));

        $basket->cust_email = $request->params('cust_email');
        $basket->cust_mphone = $request->params('cust_mphone');
        $basket->cust_name = $request->params('cust_name');
        $basket->status = 1;
        XMI::store($basket);

        //$pprice = number_format($product->price, 2, '.');
        //$textBasket = $basket->product_name . "," . number_format($basket->subtotal, 2, '.', '') . ",1,;Service Charge,1,2000.00;";

        $params = array();
        $params['MALLID'] = myDoku::$MALLID;
        $params['PAYMENTCHANNEL'] = $basket->paymentchannel;
        $params['CHAINMERCHANT'] = 'NA';
        $params['AMOUNT'] = number_format($basket->grandtotal, 2, '.', '');
        $params['PURCHASEAMOUNT'] = $params['AMOUNT'];
        $params['TRANSIDMERCHANT'] = $basket->transid;
        $params['WORDS'] = sha1(
                $params['AMOUNT'] .
                myDoku::$MALLID .
                myDoku::$sharedkey .
                $params['TRANSIDMERCHANT']
        );
        $params['REQUESTDATETIME'] = date('YmdHis');
        $params['CURRENCY'] = 360;
        $params['PURCHASECURRENCY'] = 360;
        $params['SESSIONID'] = $basket->sessid;
        $params['MOBILEPHONE'] = $basket->cust_mphone;
        $params['WORKPHONE'] = $basket->cust_mphone;
        $params['NAME'] = $basket->cust_name;
        $params['EMAIL'] = $basket->cust_email;
        $params['BASKET'] = $basket->product_name . ',' .
                number_format($basket->subtotal, 2, '.', '') . ',1,' . number_format($basket->subtotal, 2, '.', '') .
                ';Service Charge,2000.00,1,2000.00';

        $output = array('params' => $params, 'endpoint' => myDoku::$productionEndpoint);

        $trx = array();
        $trx['amount'] = $params['AMOUNT'];
        $trx['transidmerchant'] = $params['TRANSIDMERCHANT'];
        $trx['payment_channel'] = $params['PAYMENTCHANNEL'];
        $trx['session_id'] = $params['SESSIONID'];
        $trx['process_datetime'] = date("Y-m-d H:i:s");
        $trx['process_type'] = 'REQUEST';
        $trx['ip_address'] = myDoku::getipaddress();
        $trx['message'] = "Request process message come from merchant";
        $trx['words'] = $params['WORDS'];
        myDoku::add_dokuonecheckout($trx);

        echo json_encode($output);
    }

    /**
     * Identify is a feature which takes place after the customer clicks the ‘Submit Payment’ button and before the payment is processed
     */
    static function onDokuIdentify() {
        $app = \Slim\Slim::getInstance();
        $app->response->headers->set('Content-Type', 'text/html');
        $request = $app->request();

        myDoku::serverLog();

        $trx = array();
        $trx['amount'] = $request->params('AMOUNT');
        $trx['transidmerchant'] = $request->params('TRANSIDMERCHANT');
        $trx['payment_channel'] = $request->params('PAYMENTCHANNEL');
        $trx['session_id'] = $request->params('SESSIONID');
        $trx['process_datetime'] = date("Y-m-d H:i:s");
        $trx['process_type'] = 'IDENTIFY';
        $trx['ip_address'] = myDoku::getipaddress();
        $trx['message'] = "Identify process message come from DOKU";

        $basketRow = XMI::getRow("SELECT * FROM basket WHERE transid=? LIMIT 1", array($trx['transidmerchant']));

        //-- check ip address yang kirim data, yg request harus ip si doku
        $clientIp = myDoku::getipaddress();
        if (substr($clientIp, 0, strlen(myDoku::$ip_range)) !== myDoku::$ip_range) {
            echo "Stop : IP Not Allowed : " . $clientIp;
            return;
        }


        if (intval($trx['amount']) != intval($basketRow['grandtotal'])) {
            echo "Stop : Amount Not Valid.";
            myDoku::errorLog("Amount Not Valid.");
            return;
        }


        # Insert transaction identify to table onecheckout
        myDoku::add_dokuonecheckout($trx);


        //-- jika semua validasi terlewati hanya ada tulisan CONTINUE
        echo "Continue";
    }

    # Metode pembayaran yg digunakan :
    # 15 kartu kredit
    # 07 transfer bank
    # 14 Alfa grup 
    # 04 DOKU Wallet
    # 02 Mandiri Clickpay

    static function onDokuNotify() {
        $app = \Slim\Slim::getInstance();
        $app->response->headers->set('Content-Type', 'text/html');
        $request = $app->request();

        myDoku::serverLog();

        $trx = array();
        $trx['words'] = $request->params('WORDS');
        $trx['amount'] = $request->params('AMOUNT');
        $trx['transidmerchant'] = $request->params('TRANSIDMERCHANT');
        $trx['result_msg'] = $request->params('RESULTMSG');
        $trx['verify_status'] = $request->params('VERIFYSTATUS');

        $trx['ip_address'] = myDoku::getipaddress();
        $trx['response_code'] = $request->params('RESPONSECODE');
        $trx['approval_code'] = $request->params('APPROVALCODE');
        $trx['payment_channel'] = $request->params('PAYMENTCHANNEL');
        $trx['payment_code'] = $request->params('PAYMENTCODE');
        $trx['session_id'] = $request->params('SESSIONID');
        $trx['bank_issuer'] = $request->params('BANK');
        $trx['creditcard'] = $request->params('MCN');
        $trx['doku_payment_datetime'] = $request->params('PAYMENTDATETIME');
        $trx['process_datetime'] = date("Y-m-d H:i:s");
        $trx['verify_id'] = $request->params('VERIFYID');
        $trx['verify_score'] = (int) $request->params('VERIFYSCORE');
        $trx['notify_type'] = $request->params('STATUSTYPE');


        switch ($trx['notify_type']) {
            case "P":
                $trx['process_type'] = 'NOTIFY';
                break;

            case "V":
                $trx['process_type'] = 'REVERSAL';
                break;
        }

        /*
          $words = sha1(trim($trx['amount']) .
          trim(myDoku::$MALLID) .
          trim(myDoku::$sharedkey) .
          trim($trx['transidmerchant']) .
          trim($trx['result_msg']) .
          trim($trx['verify_status']));
         */
        $words = sha1(
                trim($trx['amount']) .
                trim(myDoku::$MALLID) .
                trim(myDoku::$sharedkey) .
                trim($trx['transidmerchant'])
        );


        //-- check apakah ada data post yang dikirim
        $check1 = filter_input(INPUT_POST, 'RESULTMSG');
        if (!$check1) {
            echo "Stop : Access Not Valid";
            myDoku::errorLog("Access Not Valid");
            return;
        }

        //-- check ip address yang kirim data, yg request harus ip si doku
        $clientIp = myDoku::getipaddress();
        if (substr($clientIp, 0, strlen(myDoku::$ip_range)) !== myDoku::$ip_range) {
            echo "Stop : IP Not Allowed : " . $clientIp;
            myDoku::errorLog("IP Not Allowed : " . $clientIp);
            return;
        }

        if ($trx['words'] == $words) {
            echo "Stop : Request Not Valid. WORDS NOT MATCH";
            myDoku::errorLog("WORDS NOT MATCH");
            return;
        }

        $result = myDoku::checkTrx($trx);
        if ($result < 1) {
            echo "Stop : Transaction Not Found";
            myDoku::errorLog("checkTrx Not Found");
            return;
        }

        //-- validate order 
        $row = XMI::getRow("SELECT id FROM basket WHERE transid=?", array($trx['transidmerchant']));
        if (intval($row['id']) <= 0) {
            echo "Stop : Transaction Not Found";
            myDoku::errorLog("Transaction Not Found");
            return;
        }

        //$order_state = 13;
        //$dokuonecheckout->validateOrder($trx['transidmerchant'], $order_state, $trx['amount'], "DOKUOnecheckout", $trx['transidmerchant']);

        $use_edu = FALSE;
        //$order_id = $dokuonecheckout->get_order_id($trx['transidmerchant']);

        switch (TRUE) {
            case ( $trx['result_msg'] == "SUCCESS" && $trx['notify_type'] == "P" && in_array($trx['payment_channel'], array("05", "14")) ):
                $trx['message'] = "Notify process message come from DOKU. Success : completed";
                $status = "completed";
                $status_no = 2;
                break;

            case ( $trx['result_msg'] == "SUCCESS" && $trx['notify_type'] == "P" && intval($use_edu) == 1 ):
                $trx['message'] = "Notify process message come from DOKU. Success but using EDU : pending";
                $status = "on-hold";
                break;

            case ( $trx['result_msg'] == "SUCCESS" && $trx['notify_type'] == "P" && !$use_edu ):
                $trx['message'] = "Notify process message come from DOKU. Success : completed";
                $status = "completed";
                $status_no = 2;
                break;

            case ( $trx['result_msg'] == "FAILED" && $trx['notify_type'] == "P" ):
                $trx['message'] = "Notify process message come from DOKU. Transaction failed : canceled";
                $status = "failed";
                $status_no = 6;
                break;

            case ( $trx['notify_type'] == "V" ):
                $trx['message'] = "Notify process message come from DOKU. Void by EDU : canceled";
                $status = "failed";
                $status_no = 6;
                break;

            default:
                $trx['message'] = "Notify process message come from DOKU, use default rule : canceled";
                $status = "failed";
                $status_no = 6;
                break;
        }

        //-- set_order_status
        XMI::exec("UPDATE basket SET status = ? WHERE transid=?", array($status_no, $trx['transidmerchant']));

        # Insert transaction notify to table onecheckout
        myDoku::add_dokuonecheckout($trx);

        if ($status == "completed" && $status_no == 2) {
            self::onPaymentDone($trx['transidmerchant']);
        }

        //-- jika semua validasi terlewati hanya ada tulisan CONTINUE
        echo "Continue";
    }

    static function onDokuReview() {
        $app = \Slim\Slim::getInstance();
        $app->response->headers->set('Content-Type', 'text/html');
        $request = $app->request();

        myDoku::serverLog();

        $trx = array();
        $trx['words'] = $request->params('WORDS');
        $trx['amount'] = $request->params('AMOUNT');
        $trx['transidmerchant'] = $request->params('TRANSIDMERCHANT');
        $trx['result_msg'] = $request->params('RESULTMSG');
        $trx['verify_status'] = $request->params('VERIFYSTATUS');

        $trx['ip_address'] = myDoku::getipaddress();
        $trx['response_code'] = $request->params('RESPONSECODE');
        $trx['approval_code'] = $request->params('APPROVALCODE');
        $trx['payment_channel'] = $request->params('PAYMENTCHANNEL');
        $trx['payment_code'] = $request->params('PAYMENTCODE');
        $trx['session_id'] = $request->params('SESSIONID');
        $trx['bank_issuer'] = $request->params('BANK');
        $trx['creditcard'] = $request->params('MCN');
        $trx['doku_payment_datetime'] = $request->params('PAYMENTDATETIME');
        $trx['process_datetime'] = date("Y-m-d H:i:s");
        $trx['verify_id'] = $request->params('VERIFYID');
        $trx['verify_score'] = (int) $request->params('VERIFYSCORE');
        $trx['notify_type'] = $request->params('STATUSTYPE');
        $trx['process_type'] = 'REVIEW';

        /*
          $words = sha1(trim($trx['amount']) .
          trim(myDoku::$MALLID) .
          trim(myDoku::$sharedkey) .
          trim($trx['transidmerchant']) .
          trim($trx['result_msg']) .
          trim($trx['verify_status']));
         */
        $words = sha1(
                trim($trx['amount']) .
                trim(myDoku::$MALLID) .
                trim(myDoku::$sharedkey) .
                trim($trx['transidmerchant'])
        );

        //-- check apakah ada data post yang dikirim
        $check1 = filter_input(INPUT_POST, 'RESULTMSG');
        if (!$check1) {
            echo "Stop : Access Not Valid";
            myDoku::errorLog("Access Not Valid");
            return;
        }

        //-- check ip address yang kirim data, yg request harus ip si doku
        $clientIp = myDoku::getipaddress();
        if (substr($clientIp, 0, strlen(myDoku::$ip_range)) !== myDoku::$ip_range) {
            echo "Stop : IP Not Allowed : " . $clientIp;
            myDoku::errorLog("IP Not Allowed : " . $clientIp);
            return;
        }

        if ($trx['words'] == $words) {
            echo "Stop : Request Not Valid. WORDS NOT MATCH";
            myDoku::errorLog("WORDS NOT MATCH");
            return;
        }

        $result = myDoku::checkTrx($trx);
        if ($result < 1) {
            echo "Stop : Transaction Not Found";
            myDoku::errorLog("checkTrx Not Found");
            return;
        }

        //-- validate order 
        $row = XMI::getRow("SELECT id FROM basket WHERE transid=?", array($trx['transidmerchant']));
        if (intval($row['id']) <= 0) {
            echo "Stop : Transaction Not Found";
            myDoku::errorLog("Transaction Not Found");
            return;
        }

        switch (TRUE) {
            case ( $trx['verify_status'] == "APPROVE" ):
                $trx['message'] = "EDU Review process message come from DOKU. DOKU Payment and Verification Success : " . $trx['verify_status'];
                $status = "completed";
                $status_no = 2;
                break;

            case ( $trx['verify_status'] == "REVIEW" ):
                $trx['message'] = "EDU Review process message come from DOKU. DOKU Payment Success with no history card data : " . $trx['verify_status'];
                $status = "completed";
                $status_no = 2;
                break;

            case ( $trx['verify_status'] == "REJECT" || $trx['verify_status'] == "HIGHRISK" || $trx['verify_status'] == "NA" ):
                $trx['message'] = "EDU Review process message come from DOKU. DOKU Verification result is bad : " . $trx['verify_status'];
                $status = "failed";
                $status_no = 6;
                break;

            default:
                $trx['message'] = "EDU Review process message come from DOKU. DOKU Verification result is bad : " . $trx['verify_status'];
                $status = "failed";
                $status_no = 6;
                break;
        }

        //-- set_order_status
        XMI::exec("UPDATE basket SET status = ? WHERE transid=?", array($status_no, $trx['transidmerchant']));

        # Insert transaction notify to table onecheckout
        myDoku::add_dokuonecheckout($trx);

        if ($status == "completed" && $status_no == 2) {
            self::onPaymentDone($trx['transidmerchant']);
        }

        //-- jika semua validasi terlewati hanya ada tulisan CONTINUE
        echo "Continue";
    }

    /*
      static function onDokuNotify() {
      $app = \Slim\Slim::getInstance();
      $app->response->headers->set('Content-Type', 'text/html');
      $request = $app->request();

      myDoku::serverLog();

      //-- check apakah ada data post yang dikirim
      $check1 = filter_input(INPUT_POST, 'RESULTMSG');
      if (!$check1) {
      echo "Stop : Access Not Valid";
      return;
      }

      //-- check ip address yang kirim data, yg request harus ip si doku
      $clientIp = myDoku::getipaddress();
      if (substr($clientIp, 0, strlen(myDoku::$ip_range)) !== myDoku::$ip_range) {
      echo "Stop : IP Not Allowed : " . $clientIp;
      return;
      }

      //-- deklarasi semua variabel yang diterima
      $params = array();
      $params['PAYMENTDATETIME'] = $request->params('PAYMENTDATETIME');
      $params['PURCHASECURRENCY'] = $request->params('PURCHASECURRENCY');
      $params['PAYMENTCHANNEL'] = $request->params('PAYMENTCHANNEL');
      $params['AMOUNT'] = $request->params('AMOUNT');
      $params['PAYMENTCODE'] = $request->params('PAYMENTCODE');
      $params['MCN'] = $request->params('MCN');
      $params['WORDS'] = $request->params('WORDS');
      $params['RESULTMSG'] = $request->params('RESULTMSG');
      $params['VERIFYID'] = $request->params('VERIFYID');
      $params['TRANSIDMERCHANT'] = $request->params('TRANSIDMERCHANT');
      $params['BANK'] = $request->params('BANK');
      $params['STATUSTYPE'] = $request->params('STATUSTYPE');
      $params['APPROVALCODE'] = $request->params('APPROVALCODE');
      $params['EDUSTATUS'] = $request->params('EDUSTATUS');
      $params['THREEDSECURESTATUS'] = $request->params('THREEDSECURESTATUS');
      $params['VERIFYSCORE'] = $request->params('VERIFYSCORE');
      $params['CURRENCY'] = $request->params('CURRENCY');
      $params['RESPONSECODE'] = $request->params('RESPONSECODE');
      $params['CHNAME'] = $request->params('CHNAME');
      $params['BRAND'] = $request->params('BRAND');
      $params['VERIFYSTATUS'] = $request->params('VERIFYSTATUS');
      $params['SESSIONID'] = $request->params('SESSIONID');
      $params['LIABILITY'] = $request->params('LIABILITY');


      $generatedWords = sha1(
      $params['AMOUNT'] .
      myDoku::$MALLID .
      myDoku::$sharedkey .
      $params['TRANSIDMERCHANT']
      );

      //-- check apakah words valid
      if ($params['WORDS'] !== $generatedWords) {
      echo "Stop : Request Not Valid. WORDS NOT MATCH";
      return;
      }


      //-- cek apakah transaksi tsb sudah di proses sampe tahap mana
      //-- jika semua validasi terlewati hanya ada tulisan CONTINUE
      echo "Continue";
      }
     */

    static function onPaymentDone($transid) {
        $basket = XMI::findOne('basket', 'transid=?', array($transid));

        //-- cek mencegah agar si player gak terima diamond lebih dari sekali
        $cekrow = XMI::getRow("SELECT id FROM diamondpurchased WHERE order_id =? LIMIT 1", array($basket->transid));

        if (intval($basket->status) != 2 || intval($cekrow['id'] > 0)) {
            myDoku::errorLog('insert diamond purchase fail');
            return;
        }

        XMI::begin();
        try {
            //-- update diamond player
            $player = XMI::load('player', $basket->player_id);
            $player->diamonds = intval($player->diamonds) + intval($basket->dvalue);
            XMI::store($player);

            //-- add diamondpurchased
            $buylog = new ShopValidation();
            $buylog->inputPurchasedDiamond($basket->player_id, $basket->product_sku, $player->platform, $basket->transid, 'doku-payment');

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            myDoku::errorLog($e->getMessage());
        }
    }

}

class myDoku {

    //static $MALLID = '000100018004341';
    static $MALLID = '2219';
    //static $TID = '01834199';
    static $MALLID_Sandbox = '4312';
    static $productionEndpoint = 'https://pay.doku.com/Suite/Receive';
    static $developmentEndpoint = 'https://staging.doku.com/Suite/Receive';
    //static $sharedkey = '3yRHhd2Z9vH6';
    static $sharedkey = '3yRHhd2Z9vH6';
    static $ip_range = '103.10.129'; //-- ip range saja, karna ekor nya bisa berganti

    static function getipaddress() {
        $ip = '';

        /* $v1 = filter_input(INPUT_SERVER, 'HTTP_CLIENT_IP');
          $v2 = filter_input(INPUT_SERVER, 'HTTP_X_FORWARDED_FOR');
          $v3 = filter_input(INPUT_SERVER, 'REMOTE_ADDR');

          if (!$v1) {
          $ip = $v1;
          } elseif (!$v2) {
          $ip = $v2;
          } else {
          $ip = $v3;
          } */


        if (!empty($_SERVER['HTTP_CLIENT_IP'])) {
            $ip = $_SERVER['HTTP_CLIENT_IP'];
        } elseif (!empty($_SERVER['HTTP_X_FORWARDED_FOR'])) {
            $ip = $_SERVER['HTTP_X_FORWARDED_FOR'];
        } else {
            $ip = $_SERVER['REMOTE_ADDR'];
        }


        return $ip;
    }

    static function serverLog() {
        $filepath = basepath . '/doku-debug.txt';
        $actual_link = "http://$_SERVER[HTTP_HOST]$_SERVER[REQUEST_URI]";

        $text = date('Y-m-d H:i:s') . ' | ' . $actual_link . ' | ' . json_encode($_REQUEST);
        $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);

        echo $myfile;
    }

    static function errorLog($text) {
        $filepath = basepath . '/doku-debug.txt';
        $actual_link = "http://" . $_SERVER[HTTP_HOST] . $_SERVER[REQUEST_URI];

        $text = date('Y-m-d H:i:s') . ' | Error | ' . $actual_link . ' | ' . $text;
        $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);

        echo $myfile;
    }

    static function debug($arrayObject) {
        $filepath = basepath . '/doku-debug.txt';
        $actual_link = "http://" . $_SERVER[HTTP_HOST] . $_SERVER[REQUEST_URI];
        $object = (array) $arrayObject;

        $text = date('Y-m-d H:i:s') . ' | debug | ' . $actual_link . ' | ' . json_encode($object);
        $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);

        echo $myfile;
    }

    static function checkTrx($trx, $process = 'REQUEST', $result_msg = '') {

        if ($result_msg == "PENDING") {
            return 0;
        }

        $check_result_msg = "";
        if (!empty($result_msg)) {
            $check_result_msg = " AND result_msg = '$result_msg'";
        }

        $sql = "SELECT id FROM dokuonecheckout" .
                " WHERE process_type = '$process'" .
                $check_result_msg .
                " AND transidmerchant = '" . $trx['transidmerchant'] . "'" .
                " AND amount = '" . $trx['amount'] . "'" .
                " AND session_id = '" . $trx['session_id'] . "'";

        $rows = XMI::getAll($sql);

        return count($rows);
    }

    static function add_dokuonecheckout($datainsert) {
        $SQL = "";

        foreach ($datainsert as $field_name => $field_data) {
            $SQL .= " $field_name = '$field_data',";
        }
        $sql_insert = substr($SQL, 0, -1);

        $query = "INSERT INTO dokuonecheckout SET $sql_insert";


        XMI::begin();
        try {
            XMI::exec($query);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            myDoku::errorLog($e->getMessage());
        }
    }

}

class Product_Service {

    var $filepath = '';

    /**
     * @var array of object product
     */
    var $data = array();

    function __construct() {
        $this->filepath = basepath . '/masterdata/shop-products.json';
        $stream = file_get_contents($this->filepath);
        $this->data = json_decode($stream);
    }

    function getProduct($sku) {
        $result = false;
        foreach ($this->data as $product) {
            if ($product->sku === $sku) {
                $result = $product;
                break;
            }
        }
        return $result;
    }

}
