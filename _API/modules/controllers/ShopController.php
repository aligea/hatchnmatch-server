<?php

class Shop_Controller {

    static function buy() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //MyDebugging::serverRequest();
        $buyLog = new ShopValidation();

        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);

        $receipt = $request->params('receipt');
        $platform = strtolower($request->params('platform'));
        $product = $request->params('product');
        $items = explode('_', $product);
        $amountOfDiamonds = intval($items[0]);
        $isValidationOk = false;

        if ($platform == 'ios') {
            $validator = new itunesReceiptValidator(itunesReceiptValidator::PRODUCTION_URL, $receipt);
            $result = $validator->validateReceipt();

            $purchased = $result->in_app[0];
            $orderId = $purchased->transaction_id;

            if (count($result->in_app) > 0) {
                // $isValidationOk = true;
                $isValidationOk = $buyLog->inputPurchasedDiamond($playerId, $product, $platform, $orderId, $receipt);
            }
        }

        if ($platform == 'android') {
            // google authencation
            $client_email = '487763627758-compute@developer.gserviceaccount.com';
            $p12_key_path = basepath . '/HatchMarket-1cb8871105cc.p12';

            // receipt data
            $package_name = 'com.sepuluhmultindo.hatchmarket';
            $product_id = $request->params('product');
            $dataJson = json_decode($receipt, true);
            $purchase_token = $dataJson['purchaseToken'];
            $oid = substr($dataJson['purchaseToken'], 0, 24);
            //$options = array();
            $validator = new ReceiptValidator\GooglePlay\ServiceAccountValidator(array(
                'client_email' => $client_email,
                'p12_key_path' => $p12_key_path
            ));
            $response = $validator->setPackageName($package_name)->setProductId($product_id)->setPurchaseToken($purchase_token)->validate();
            $isValidationOk = $response;

            if ($isValidationOk) {
                $isValidationOk = $buyLog->inputPurchasedDiamond($playerId, $product_id, $platform, $oid, $purchase_token);
            }
        }

        XMI::begin();
        try {

            if ($isValidationOk) {

                //-- ## Inject Balance
                $blnc = XMI::dispense('balance');
                $blnc->transon = date(serverDateFormat);
                $blnc->player_id = $player->id;
                $blnc->username = $player->username;
                $blnc->coin_before = $player->coins;
                $blnc->coin_after = $player->coins;
                $blnc->diamond_before = $player->diamonds;
                $blnc->diamond_after = intval($player->diamonds) + intval($amountOfDiamonds);
                $blnc->description = 'purchase diamond ' . $product;
                $blnc->ctype = 'diamond';
                $blnc->cvalue = $amountOfDiamonds;
                $blnc->cflow = 'plus';
                XMI::store($blnc);
                //-- ##
                //

                $player->diamonds += $amountOfDiamonds;
                XMI::store($player);
            }

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }


        $message = "";
        
        /*
        $isPromoSession = true;
        if ($isPromoSession && $isValidationOk) {
            $promo = new Shop_Promo($playerId);
            if ($product == '60_diamonds') {
                $message = $promo->promo5();
            }
        }
        */
        XMI::close();


        self::serverLog();

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'status' => 'OK',
            'message' => $message
        );
        echo json_encode($output);
    }

    static function purchaseCoin() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $cmid = intval($request->params('cmid'));

        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);

        $coinService = new Shop_Coin();
        $coinProduct = $coinService->getCoinProduct($cmid);

        //-- validasi diamond si player cukup gak
        if (intval($player->diamonds) < intval($coinProduct->diamond_fee)) {
            return;
        }

        $coinpurchased = XMI::dispense('coinpurchased');
        $coinpurchased->transon = date(serverDateFormat);
        $coinpurchased->player_id = $player->id;
        $coinpurchased->username = $player->username;
        $coinpurchased->coin_before = intval($player->coins);
        $coinpurchased->coin_after = intval($player->coins) + intval($coinProduct->coin_amount);
        $coinpurchased->diamond_before = intval($player->diamonds);
        $coinpurchased->diamond_after = intval($player->diamonds) - intval($coinProduct->diamond_fee);
        $coinpurchased->diamond_fee = intval($coinProduct->diamond_fee);
        $coinpurchased->coin_pack = $coinProduct->product_id;

        $player->coins = intval($player->coins) + intval($coinProduct->coin_amount);
        $player->diamonds = intval($player->diamonds) - intval($coinProduct->diamond_fee);

        if ($player->coins < 0) {
            
        }

        XMI::begin();
        try {
            XMI::store($coinpurchased);


            XMI::store($player);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    static function serverLog() {
        $directory = basepath . '/purchase-log';
        if (!is_dir($directory)) {
            mkdir($directory);
        }
        $filepath = $directory . '/' . date('Y-m-d') . '.txt';
        $pid = XMI::identifyRequest();

        $text = date('Y-m-d H:i:s') . ' | ' . $pid . ' | ' . json_encode($_REQUEST);
        file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);

        //echo $myfile;
    }

}

/**
 * Promo
 */
class Shop_Promo {

    var $playerId = 0;

    function __construct($playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }
    }

    /**
     * 10_diamond
     * # 1 mini incubator
     * # 1 decor Hut Of Solon, id =
     */
    function promo1() {
        $incubatorId = 1;
        $decorId = 1;

        //-- save decor in inventory
        $invSlotServ = new InventorySlot($this->playerId);
        $invSlotServ->addItemDecor($decorId);

        //-- increase mini incubator that player have
        $service = new Incubator_Service();
        $miniIncubatorOfPlayer = $service->getIncubator($incubatorId);
        $miniIncubatorOfPlayer->playerHave = intval($miniIncubatorOfPlayer->playerHave) + 1;
        $service->save($miniIncubatorOfPlayer);

        return "You get 1 mini incubator and 1 decoration in your inventory slot.";
    }

    /**
     * 4 Decor
     * 2 item ("id": 4, "name": "Vortex Portal" ; "id": 1, "name": "Mystical Potion")
     * 1 mighty
     */
    function promo2() {

        //-- bonus mighty
        $service = new Incubator_Service();
        $incubatorOfPlayer = $service->getIncubator(4);
        $incubatorOfPlayer->playerHave = intval($incubatorOfPlayer->playerHave) + 1;
        $service->save($incubatorOfPlayer);

        //-- bonus item
        $invSlotService = new InventorySlot($this->playerId);
        $invSlotService->addItemEquipment(1);
        $invSlotService->addItemEquipment(4);

        // bonus decor
        $invSlotService->addItemDecor(1);
        $invSlotService->addItemDecor(6);
        $invSlotService->addItemDecor(2);
        $invSlotService->addItemDecor(20);

        return "You get 1 Mighty Incubator, 2 equipment items and 4 decorations in your inventory slot.";
    }

    /**
     * 1 normal pellet, eqid = 3
     * 1 special syringe, eqid = 2
     */
    function promo3() {
        //-- bonus item
        $invSlotService = new InventorySlot($this->playerId);
        $invSlotService->addItemEquipment(2);
        $invSlotService->addItemEquipment(3);
        return "You get 1 Normal Pellet, 1 Special Sryringe.";
    }

    function promo4() {
        $bonusHelperIds = array(1, 2, 3, 4, 5, 6);
        $helperServ = new hnm_Helper($this->playerId);
        foreach ($bonusHelperIds as $helperId) {
            $saldoItem = $helperServ->getSaldoItem($helperId);
            $saldoItem->saldo = intval($saldoItem->saldo) + 1;
            $helperServ->storeSaldo($saldoItem);
        }
        return "You get bonus, the set of helper in Hatch n Match.";
    }

    /**
     * 60_diamond
     * # 10 mini incubator
     */
    function promo5() {
        $incubatorId = 1;

        //-- increase mini incubator that player have
        $service = new Incubator_Service();
        $miniIncubatorOfPlayer = $service->getIncubator($incubatorId);
        $miniIncubatorOfPlayer->playerHave = intval($miniIncubatorOfPlayer->playerHave) + 10;
        $service->save($miniIncubatorOfPlayer);

        return "You get 10 mini incubator";
    }

}

/*
  Status	Description
  0	The receipt provided is valid.
  21000	The App Store could not read the JSON object you provided.
  21002	The data in the receipt-data property was malformed.
  21003	The receipt could not be authenticated.
  21004	The shared secret you provided does not match the shared secret on file for your account.Only returned for iOS 6 style transaction receipts for auto-renewable subscriptions.
  21005	The receipt server is not currently available.
  21006	This receipt is valid but the subscription has expired. When this status code is returned to your server, the receipt data is also decoded and returned as part of the response.Only returned for iOS 6 style transaction receipts for auto-renewable subscriptions.
  21007	This receipt is a sandbox receipt, but it was sent to the production server.
  21008	This receipt is a production receipt, but it was sent to the sandbox server.
 */

/*
  object(stdClass)#105 (15) {
  ["original_purchase_date_pst"]=>
  string(39) "2016-12-25 06:32:09 America/Los_Angeles"
  ["purchase_date_ms"]=>
  string(13) "1482676329416"
  ["unique_identifier"]=>
  string(40) "d3c7b52a72f90df0df09a0900e5a9fe7d6bbd4ad"
  ["original_transaction_id"]=>
  string(16) "1000000261344768"
  ["bvrs"]=>
  string(7) "0.0.8.4"
  ["transaction_id"]=>
  string(16) "1000000261344768"
  ["quantity"]=>
  string(1) "1"
  ["unique_vendor_identifier"]=>
  string(36) "02B83868-6F26-486A-AE70-BFEF85BD6908"
  ["item_id"]=>
  string(10) "1180062768"
  ["product_id"]=>
  string(39) "com.10multindo.hatchmarket.370_diamonds"
  ["purchase_date"]=>
  string(27) "2016-12-25 14:32:09 Etc/GMT"
  ["original_purchase_date"]=>
  string(27) "2016-12-25 14:32:09 Etc/GMT"
  ["purchase_date_pst"]=>
  string(39) "2016-12-25 06:32:09 America/Los_Angeles"
  ["bid"]=>
  string(26) "com.10multindo.hatchmarket"
  ["original_purchase_date_ms"]=>
  string(13) "1482676329416"
  }
 */

class itunesReceiptValidator {

    const SANDBOX_URL = 'https://sandbox.itunes.apple.com/verifyReceipt';
    const PRODUCTION_URL = 'https://buy.itunes.apple.com/verifyReceipt';

    function __construct($endpoint, $receipt = NULL) {
        $this->setEndPoint($endpoint);
        if ($receipt) {
            $this->setReceipt($receipt);
        }
    }

    function getReceipt() {
        return $this->receipt;
    }

    function setReceipt($receipt) {
        if (strpos($receipt, '{') !== false) {
            $this->receipt = base64_encode($receipt);
        } else {
            $this->receipt = $receipt;
        }
    }

    function getEndpoint() {
        return $this->endpoint;
    }

    function setEndPoint($endpoint) {
        $this->endpoint = $endpoint;
    }

    function validateReceipt() {
        $response = $this->makeRequest();
        $decoded_response = $this->decodeResponse($response);
        if (!isset($decoded_response->status) || $decoded_response->status != 0) {
            throw new Exception('Invalid receipt. Status code: ' . (!empty($decoded_response->status) ? $decoded_response->status : 'N/A'));
        }
        if (!is_object($decoded_response)) {
            throw new Exception('Invalid response data');
        }
        return $decoded_response->receipt;
    }

    private function encodeRequest() {
        return json_encode(array('receipt-data' => $this->getReceipt()));
    }

    private function decodeResponse($response) {
        return json_decode($response);
    }

    private function makeRequest() {
        $ch = curl_init($this->endpoint);
        curl_setopt($ch, CURLOPT_SSL_VERIFYHOST, 0);
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, 0);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
        curl_setopt($ch, CURLOPT_POST, true);
        curl_setopt($ch, CURLOPT_POSTFIELDS, $this->encodeRequest());
        $response = curl_exec($ch);
        $errno = curl_errno($ch);
        $errmsg = curl_error($ch);
        curl_close($ch);
        if ($errno != 0) {
            throw new Exception($errmsg, $errno);
        }
        return $response;
    }

}

class Shop_Model {

    var $platform = '';
    var $endpointUrl = '';

    function __construct($_platform) {
        $this->platform;

        if (strtolower($this->platform) == 'ios') {
            $this->endpointUrl = 'https://sandbox.itunes.apple.com/verifyReceipt';
            //$this->endpointUrl = 'https://buy.itunes.apple.com/verifyReceipt';
        }
    }

    function getAmountDiamond() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $product = $request->params('product');
        $item = explode('_', $product);

        return intval($item[0]);
    }

}

/**
 * Coin Market
 * 
 */
class Shop_Coin {

    var $masterdata = array();
    var $pathfile = '';

    function __construct() {
        $this->pathfile = BASEPATH . '/masterdata/coinmarket.json';
        $jsonFile = file_get_contents($this->pathfile);
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
        unset($jsonFile);
    }

    /**
     * to fetch coin market object from master data
     * @param integer coinmarketid
     * @return stdclass object
     */
    function getCoinProduct($id) {
        $decor = null;
        foreach ($this->masterdata as $value) {
            if ($value->id == $id) {
                $decor = $value;
                break;
            }
        }
        return $decor;
    }

}
