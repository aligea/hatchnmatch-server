<?php

class Controller {

    static function fetchTotalHatching($pid) {
        $start = date('Y-m-01 00:00:00');
        $end = date(serverDateFormat);

        $sql = "SELECT COUNT(B.id) as totalhatching
	FROM eggcode B JOIN player A ON A.id = B.player_id
	WHERE A.tester = 0 AND B.player_id = '$pid' AND B.hatched_on >= '$start'  AND B.hatched_on < '$end'";

        $row = XMI::getRow($sql);

        XMI::exec("UPDATE player SET thatch=? WHERE id=?", array($row['totalhatching'], $pid));
    }

    public static function index() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $status = array();
        $status[0] = 'maintenance';
        $status[1] = 'active';

        //-- now = 3.1.0 ; min 3.0.0
        $minVerNum = 300;
        $currentVerNum = 323;
        $version = '3.2.3';
        $uuid = $request->params('uuid');

        if ($request->params('uuid') == '' || $request->params('platform') == '') {
            return false;
        }

        if ($request->params('version') == '' && $request->params('uuid') != 'hatchmarket') {
            return false;
        }

        $player = new Player_Model();

        $servermsg = 'Server is under maintenance.';
        $verNumber = intval(str_replace('.', '', $request->params('version')));


        if ($verNumber < $minVerNum) {
            $serverstatus = $status[0];
            $servermsg = 'You must update to new installer version ' . $version;
        } else {
            $serverstatus = $status[1];
        }

        //-- normalisasi versi beta test
        if ($verNumber > $currentVerNum || $uuid == 'hatchmarket') {
            $serverstatus = $status[1];
            $version = $request->params('version');
        }

        //-- normalisasi akun gm
        if ($request->params('connectedAccountId') == 'hatchmarket') {
            $serverstatus = $status[1];
            $version = '3.1.1';
        }

        /**
         * # Normalisasi akun developer
         * - exception spesifik di player id
         */
        $playerObj = XMI::load('player', $player->getId());
        if ($playerObj->tester == 1 || $uuid) {
            //$version = $_REQUEST['version'];
            //$serverstatus = $status[1];
        }

        /**
         * # Normalisasi untuk munculin kalaun akun si player sudah di banned
         */
        if ($playerObj->blacklist == 1) {
            $serverstatus = $status[0];
            $servermsg = 'Your account is temporary banned.';
        }

        //-- inject blacklist
        $sql = "SELECT DISTINCT B.uuid 
			FROM hackdetection A INNER JOIN player B ON A.player_id = B.id";
        $rows = XMI::getAll($sql);
        $blacklist = array();
        foreach ($rows as $value) {
            $blacklist[] = $value['uuid'];
        }

        if (in_array($uuid, $blacklist)) {
            return false;
        }

        //-- block sementara uuid untuk keperluan testing
        //$blacklistUuid = array('e060e9133193d4b5');
        $blacklistUuid = array();
        if (in_array($uuid, $blacklistUuid)) {
            return false;
        }

        //-- inject normalisasi versi android yang gagal 3.2.0
        /*if ($request->params('version') === '3.2.0' || $request->params('version') === '3.2.1') {
            $serverstatus = $status[0];
            $version = $request->params('version');
            $servermsg = 'Please wait several hours then update to new installer version 3.2.2';
        }*/


        //--/
        //-- inject munculin notifikasi server under maintenance
        /*$until = strtotime("2017-07-17 02:30:00");
        if (time() < $until) {
            $serverstatus = $status[0];
            $version = $request->params('version');
            $servermsg = 'Server is under maintenance. Please wait until 14/06/2017 04:30 (GMT+7)';
        } else {
            $serverstatus = $status[1];
            $version = $request->params('version');
        }
        */
        

        //-- normalisasi versi testing

        $setting = array(
            'version' => $version,
            'serverdate' => date(clientDateFormat),
            'serverstatus' => $serverstatus,
            'servermsg' => $servermsg,
            'isnewdevice' => $player->isNewPlayer,
            'ft' => $player->ft,
            'sessid' => $player->getId() . '-' . XMI::createSession(),
            'dbver' => 5
        );

        $output = array_merge($setting);

        if (intval($player->trs) === 0 && intval($player->isNewPlayer) === 0) {
            $movedata = new Movedata($player->player_id);
            $movedata->transferData();
        }

        self::fetchTotalHatching($player->getId());

        echo json_encode($output);
    }

    public static function fetchLastCode() {
        $playerId = XMI::identifyRequest();
        $sql = "SELECT A.code, B.username "
                . "FROM eggcode A INNER JOIN player B ON A.player_id = B.id "
                . "WHERE A.is_still_alive = 1 AND A.player_id != ? "
                . "ORDER BY A.id DESC LIMIT 0,5";
        $data = XMI::getAll($sql, array($playerId));

        $output = array('latestcode' => array_values($data));
        echo json_encode($output);
    }

    public static function fetchPlayerData() {
        /*
         * PlayerInfo = {"freeIncubator":"{\"transOn\":1474828698000,\"transNo\":\"7ecfb3bf076a6a9635f975fe96ac97fd\",\"startOn\":1474828698000,\"finishOn\":1474828758000}","id":1}
         */

        $playerId = XMI::identifyRequest();

        $PlayerInfo = Player_Model::getPlayerInfo($playerId);
        //$PlayerInfo->freeIncubator = Incubator_Model::getStartCountdownFreeIncubator();
        $FreeIncubator = Incubator_Model::fetchFreeIncubator($playerId);
        $IncubatorBalance = Incubator_Model::fetchAllIncubatorPlayer($playerId);

        $charService = new Character_Service($playerId);
        $invSlotService = new InventorySlot($playerId);


        $output = array(
            'PlayerInfo' => $PlayerInfo,
            'FreeIncubator' => $FreeIncubator,
            'IncubatorBalance' => $IncubatorBalance,
            'HatchingSlot' => HatchingSlot::fetchHatcingSlotPlayer($playerId),
            'PlayerChars' => $charService->getAllPlayerCharacters(),
            'InventorySlot' => $invSlotService->inventorySlotPlayer,
            'serverdate' => date(clientDateFormat)
        );

        echo json_encode($output);
    }

    public static function openFreeIncubator() {

        $playerId = XMI::identifyRequest();
        $freeIncubator = Incubator_Model::fetchFreeIncubator();

        //-- validate incubator is ready to open or not
        if (strtotime($freeIncubator->finishOn) > strtotime(date(clientDateFormat))) {
            return false;
        }

        //-- increase mini incubator that player have
        $service = new Incubator_Service();
        $miniIncubatorOfPlayer = $service->getIncubator(1);
        $miniIncubatorOfPlayer->playerHave = intval($miniIncubatorOfPlayer->playerHave) + 1;
        $status = $service->save($miniIncubatorOfPlayer);

        //-- start again countdown
        Incubator_Model::createFreeIncubator();

        $FreeIncubator = Incubator_Model::fetchFreeIncubator();
        $IncubatorBalance = Incubator_Model::fetchAllIncubatorPlayer();

        $output = array(
            'FreeIncubator' => $FreeIncubator,
            'IncubatorBalance' => $IncubatorBalance
        );

        echo json_encode($output);
    }

    public static function purchaseIncubator() {
        /*
          var incubator = this.getById(incubatorId);
          var playerInfo = izyObject('PlayerInfo').getOne();
          var incubatorTrans = {};
          var diamondTrans = {};

          incubatorTrans.transOn = Date.parse($rootScope.serverDate);
          incubatorTrans.transNo = md5(incubatorTrans.transOn);
          incubatorTrans.transType = 'buy';
          incubatorTrans.incubatorId = incubator.id;
          incubatorTrans.priceInDiamond = incubator.priceInDiamond;
          incubatorTrans.total = 1;
          izyObject('IncubatorTrans').store(incubatorTrans);

          diamondTrans.transOn = Date.parse($rootScope.serverDate);
          diamondTrans.transType = 'consume';
          diamondTrans.transTo = 'incubator';
          diamondTrans.total = incubatorTrans.priceInDiamond;
          diamondTrans.ref = incubatorTrans.transNo;
          //izyObject('DiamondTrans').store(diamondTrans);

          incubator.playerHave += incubatorTrans.total;
          izyObject('IncubatorBalance').store(incubator);

          playerInfo.diamondBalance -= diamondTrans.total;
          izyObject('PlayerInfo').store(playerInfo);

          $rootScope.playerInfo = playerInfo;
         */

        //-- declaration
        //$output = array();
        $playerId = XMI::identifyRequest();
        $app = \Slim\Slim::getInstance();

        $request = $app->request();
        $incID = $request->params('id');

        //-- get player info
        $player = XMI::load('player', $playerId);

        //-- get incubator player to purchase
        $service = new Incubator_Service();
        $incubator = $service->getIncubator($incID);

        //-- validate enough diamond or not ??
        if (intval($player->diamonds) < intval($incubator->priceInDiamond)) {
            return false;
        }

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($incubator->priceInDiamond);
        $blnc->description = 'purchase incubator id-' . $incID;
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $incubator->priceInDiamond;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- calculating +1 incubator player
        $incubator->playerHave = intval($incubator->playerHave) + 1;
        $player->diamonds = intval($player->diamonds) - intval($incubator->priceInDiamond);

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- save player incubator data
            $service->save($incubator);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        //-- response output

        $PlayerInfo = Player_Model::getPlayerInfo();
        //$PlayerInfo->freeIncubator = Incubator_Model::getStartCountdownFreeIncubator();
        //$FreeIncubator = Incubator_Model::fetchFreeIncubator();
        $IncubatorBalance = Incubator_Model::fetchAllIncubatorPlayer();

        $output = array(
            'PlayerInfo' => $PlayerInfo,
            'IncubatorBalance' => $IncubatorBalance
        );

        echo json_encode($output);
    }

    public static function deleteAccount() {
        $playerId = xmi::identifyRequest();
        $player = XMI::load('player', $playerId);

        XMI::begin();
        try {
            //-- save player data
            XMI::trash($player);

            XMI::deleteDiretoryPlayer();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();
    }

    public static function fetchMasterData($filename) {
        $filepath = BASEPATH . '/masterdata/' . $filename . '.json';

        if (is_file($filepath)) {
            $text = file_get_contents($filepath);
            $obj = json_decode($text);
            echo json_encode($obj);
        } else {
            $app = \Slim\Slim::getInstance();
            $app->halt('404', 'Not available');
            $app->stop();
        }
    }

    public static function purchaseHatchingSlot() {
        /*
          var slot = new izyObject('HatchingSlot').get(slotId);
          var playerInfo = izyObject('PlayerInfo').getOne();
          var obj = {};

          obj.transOn = Date.parse($rootScope.serverDate);
          obj.slotId = slot.id;
          obj.price = slot.price;
          izyObject('SlotPurchasing').store(obj);

          slot.isPurchased = 1;
          slot.isAvailable = 1;
          slot.isEmpty = 1;
          slot.activeIncubatorId = 0;
          slot.hatchingStart = 0;
          slot.hatchingDuration = 0;
          slot.hatchingEnd = 0;
          slot.imageToShow = '';
          slot.isHatching = 0;
          slot.isFinishWithDiamond = 0;
          slot.purchaseOn = obj.transOn;
          izyObject('HatchingSlot').store(slot);

          playerInfo.diamondBalance -= slot.price;
          izyObject('PlayerInfo').store(playerInfo);

          $rootScope.playerInfo = playerInfo;
         */

        //-- declaration
        //$output = array();
        $playerId = XMI::identifyRequest();
        $app = \Slim\Slim::getInstance();

        $request = $app->request();
        $oId = $request->params('id');

        //-- get player info
        $player = XMI::load('player', $playerId);

        //-- get hatching slot player to buy
        $service = new HatchingSlot_Service();
        $hatchingSlot = $service->getSlot($oId);

        //-- validate enough diamond or not ??
        if (intval($player->diamonds) < intval($hatchingSlot->price)) {
            return false;
        }

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($hatchingSlot->price);
        $blnc->description = 'purchase hatching slot';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $hatchingSlot->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- calculating hatching slot
        $hatchingSlot->isPurchased = 1;
        $hatchingSlot->isAvailable = 1;
        $hatchingSlot->isEmpty = 1;
        $hatchingSlot->activeIncubatorId = 0;
        $hatchingSlot->hatchingStart = 0;
        $hatchingSlot->hatchingDuration = 0;
        $hatchingSlot->hatchingEnd = 0;
        $hatchingSlot->imageToShow = '';
        $hatchingSlot->isHatching = 0;
        $hatchingSlot->isFinishWithDiamond = 0;
        $hatchingSlot->purchaseOn = XMI::getNowDateTime();

        //-- calculating player diamond
        $player->diamonds -= $hatchingSlot->price;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- save player hatching slot
            $service->save($hatchingSlot);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        //-- response output
        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'HatchingSlot' => HatchingSlot::fetchHatcingSlotPlayer()
        );

        echo json_encode($output);
    }

    private static function validateCode() {
        $playerId = XMI::identifyRequest();
        $app = \Slim\Slim::getInstance();

        $isAvailable = 'yes';
        $message = '';

        $request = $app->request();
        $eggcode = strtoupper($request->params('eggcode'));

        $hatchcingSlotService = new HatchingSlot_Service();

        //-- check if free code or not
        if ($eggcode == 'FREECODE') {
            //-- check db, exist or not
            $objFreeCode = xmi::findOne('eggcode', "player_id=? AND parent=?", array(
                        $playerId,
                        $eggcode
            ));

            if ($objFreeCode && $objFreeCode->parent == $eggcode) {
                $isAvailable = 'no';
                $message = 'Cannot use FreeCode again.!';
            } else {
                $isAvailable = 'yes';
            }

            //-- validasi gak boleh pake eggcode yang sama saat di hatching
            $data = $hatchcingSlotService->hatchingSlotPlayer;
            foreach ($data as $key => $val) {
                $value = (object) $val;
                if ($value->eggCode == $eggcode) {
                    $isAvailable = 'no';
                    $message = 'You are hatching FREECODE.';
                    break;
                }
            }
        } else {
            $rowObj = xmi::findOne('eggcode', "code=?", array($eggcode));

            if (!$rowObj) {
                $isAvailable = 'no';
                $message = 'Undefined Code.';
            } else {
                //-- cek udah pernah di pake gak eggcode sama si user (gak boleh 2x)?
                $obj = xmi::findOne('eggcode', "player_id=? AND parent=?", array(
                            $playerId,
                            $eggcode
                ));

                if ($obj) {
                    $isAvailable = 'no';
                    $message = 'You already use this code.';
                } else {
                    $isAvailable = 'yes';
                }

                //-- gak boleh pake eggcode punya dia sendiri
                if ($rowObj->player_id == $playerId) {
                    $isAvailable = 'no';
                    $message = 'Cannot use your own code.!';
                }

                //-- cek itu eggcode char yang mau dipake char nya masih hidup gak
                if (strtotime($rowObj->dead_on) < time()) {
                    $isAvailable = 'no';
                    $message = 'Oh No .. The code is not available anymore.';
                }

                //-- validasi gak boleh pake eggcode yang sama saat di hatching
                $data = $hatchcingSlotService->hatchingSlotPlayer;
                foreach ($data as $key => $value) {
                    if ($value->eggCode == $eggcode) {
                        $isAvailable = 'no';
                        $message = 'You are hatching this code.';
                        break;
                    }
                }
            }
        }

        //-- inject validasi tutorial
        $player = XMI::load('player', $playerId);
        if ($player->ft == 0 && $eggcode != 'FREECODE') {
            $isAvailable = 'no';
            $message = 'You must enter FREECODE';
        }

        $output = array(
            'availability' => $isAvailable,
            'message' => $message
        );
        return $output;
    }

    public static function checkCode() {
        $output = self::validateCode();

        echo json_encode($output);
    }

    public static function addIncubatorToSlot() {
        /*
          var obj = {};
          var hatchingSlot = new izyObject('HatchingSlot').get(this.getAvailableSlot());
          var incubator = new izyObject('IncubatorBalance').get(incubatorId);
          var playerInfo = new izyObject('PlayerInfo').getOne();

          //-- # later this must be sent data to server, if connection error then restart app

          //-- insert an HatchingEgg
          obj.playerId = playerInfo.playerId;
          obj.incubatorId = incubator.id;
          obj.slotId = $hatchingSlot->id;
          obj.hatchStart = Date.parse($rootScope.serverDate);
          obj.hatchDuration = incubator.durationInMinute * 60 * 1000; //-- in miliseconds
          obj.hatchEnd = obj.hatchStart + obj.hatchDuration;
          obj.eggCode = eggCode;
          obj.transId = md5(obj.playerId + '-' + obj.incubatorId + '-' + obj.slotId + '-' + obj.eggCode + '-' + obj.hatchStart);
          izyObject('HatchingEgg').store(obj);

          //-- update slot
          $hatchingSlot->isAvailable = 0;
          $hatchingSlot->isEmpty = 0;

          $hatchingSlot->activeIncubatorId = obj.incubatorId;
          $hatchingSlot->eggCode = eggCode;

          $hatchingSlot->hatchingStart = obj.hatchStart;
          $hatchingSlot->hatchingDuration = obj.hatchDuration;
          $hatchingSlot->hatchingEnd = obj.hatchEnd;
          $hatchingSlot->imageToShow = incubator.imageUrl[0];
          $hatchingSlot->isHatching = 1;
          $hatchingSlot->isFinishWithDiamond = 0;
          izyObject('HatchingSlot').store(hatchingSlot);

          //-- update incubator
          incubator.playerHave -= 1;
          izyObject('IncubatorBalance').store(incubator);
         */
        $playerId = XMI::identifyRequest();
        $app = \Slim\Slim::getInstance();

        //-- decalaraion request var
        $request = $app->request();
        $eggcode = strtoupper($request->params('eggcode'));
        $incubatorId = $request->params('incubatorId');
        $player = xmi::load('player', $playerId);

        //-- validate egg code
        $validateCode = self::validateCode();
        if ($validateCode['availability'] == 'no') {
            return false;
        }

        $incubatorService = new Incubator_Service();
        $hatchingSlotService = new HatchingSlot_Service();

        $incubator = $incubatorService->getIncubator($incubatorId);

        //-- validate incubatur player have
        if (intval($incubator->playerHave) <= 0) {
            return false;
        }

        //-- inject finishing tutorial after player hatch freecode
        if (strtoupper($eggcode) == 'FREECODE') {

            $player->ft = 1;
            XMI::store($player);
        }

        $hatchingSlot = $hatchingSlotService->getAvailableSlot();

        $hatchingSlot->isAvailable = 0;
        $hatchingSlot->isEmpty = 0;

        $hatchingSlot->activeIncubatorId = $incubator->id;
        $hatchingSlot->eggCode = $eggcode;
        $hatchingSlot->imageToShow = $incubator->imageUrl[0];
        $hatchingSlot->isHatching = 1;
        $hatchingSlot->isFinishWithDiamond = 0;

        $hatchingSlot->hatchingStart = XMI::getNowInMilisecond();
        $hatchingSlot->hatchStart = date(clientDateFormat);

        $hatchingSlot->hatchingDuration = $incubator->durationInMinute;

        $hatchingSlot->hatchingEnd = $hatchingSlot->hatchingStart + ($hatchingSlot->hatchingDuration * 60 * 1000);
        $hatchingSlot->hatchEnd = date(clientDateFormat, strtotime("+ $hatchingSlot->hatchingDuration minutes"));
        $hatchingSlotService->save($hatchingSlot);

        //-- calculating player incubator
        $incubator->playerHave = intval($incubator->playerHave) - 1;
        $incubatorService->save($incubator);


        $maskedEggcode = substr($eggcode, 0, 5) . '***';
        $text = $player->username . ' is hatching with ' . $incubator->name . ' by this code : ' . $maskedEggcode;
        XMI::broadcastMessage($text);

        $output = array(
            'IncubatorBalance' => Incubator_Model::fetchAllIncubatorPlayer(),
            'HatchingSlot' => HatchingSlot::fetchHatcingSlotPlayer()
        );
        echo json_encode($output);
    }

    static function hatchingSlotFinishNow() {
        /*
          var slot = izyObject('HatchingSlot').get(slotId);
          var countdown = this.getTimeRemaining(slot.hatchingEnd);
          var remainingDiamond = Math.ceil(countdown.total / 60 / 60 / 1000);
          var obj = {};
          var playerInfo = izyObject('PlayerInfo').getOne();

          playerInfo.diamondBalance -= remainingDiamond;
          izyObject('PlayerInfo').store(playerInfo);

          slot.isFinishWithDiamond = 1;
          izyObject('HatchingSlot').store(slot);

          obj.hatchingTransId = slot.transId;
          obj.transOn = Date.parse($rootScope.serverDate);
          obj.amountDiamond = remainingDiamond;
          obj.hatchingStart = slot.hatchingStart;
          obj.hatchingEnd = slot.hatchingEnd;
          obj.hatchDiff = obj.hatchingEnd - obj.transOn;
          izyObject('HatchingWithDiamond').store(obj);

          $rootScope.playerInfo = playerInfo;
         */
        $playerId = XMI::identifyRequest();
        $app = \Slim\Slim::getInstance();

        //-- decalaraion request var
        $request = $app->request();
        $slotId = strtoupper($request->params('slotId'));

        $player = XMI::load('player', $playerId);
        $hatchingSlotService = new HatchingSlot_Service();
        $hatchingSlot = $hatchingSlotService->getSlot($slotId);

        $countdown = XMI::getTimeRemaining($hatchingSlot->hatchEnd);
        $remainingDiamond = ceil($countdown->total / 60 / 60);

        if ($remainingDiamond <= 0) {
            $remainingDiamond = 0;
        }

        //-- validate diamond of player is enough or not
        if ($player->diamonds < $remainingDiamond) {
            return false;
        }

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($remainingDiamond);
        $blnc->description = 'Finish now hatching slot';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $remainingDiamond;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- calculating diamond player
        $player->diamonds -= $remainingDiamond;

        //-- manipulating hatching slot
        $hatchingSlot->isFinishWithDiamond = 1;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- save player hatching slot data
            $hatchingSlotService->save($hatchingSlot);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'HatchingSlot' => HatchingSlot::fetchHatcingSlotPlayer()
        );
        echo json_encode($output);
    }

    /**
     *
     */
    static function openFinishedHatchingSlotIncubator() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();
        //$_SESSION[session_id()]['active_id'] = 1;
        $playerId = XMI::identifyRequest();
        $slotId = $request->params('id');

        //-- declaration
        $player = XMI::load('player', $playerId);
        $newEggCode = XMI::dispense('eggcode');
        $hatchingSlotService = new HatchingSlot_Service();
        $hatchingSlot = $hatchingSlotService->getSlot($slotId);

        $charService = new Character_Service();
        $playerChars = $charService->playerChars;
        $currentNumOfChar = count($playerChars);

        //-- validate the hatching slot incubator
        if (!$hatchingSlot->isHatching) {
            return false;
        }
        if ($hatchingSlot->isFinishWithDiamond != 1) {
            $mustEnd = strtotime($hatchingSlot->hatchEnd);
            if (time() < $mustEnd) {
                return false;
            }
        }

        //-- validate if population full cannot open incubator
        if ($player->max_population < ($currentNumOfChar + 1)) {
            return false;
        }

        //-- inject fix code for laggy response time
        $hatchedChar = null;
        while ($hatchedChar == null) {
            $hatchedChar = $charService->getHatchedCharacter($hatchingSlot->activeIncubatorId);
        }
        //$hatchedChar = $charService->getHatchedCharacter($hatchingSlot->activeIncubatorId);
        //-- for testing purpose
        //$hatchedChar = $charService->getChar(1);
        /* if($player->tester == 1 && $hatchingSlot->activeIncubatorId == 5){
          $hatchedChar = $charService->getChar(20);
          } */

        $statsChar = (array) $hatchedChar->stats;
        $lifespanday = $statsChar['lifespanday'];

        $newEggCode->code = XMI::generateEggCode();
        $newEggCode->parent = $hatchingSlot->eggCode;
        $newEggCode->stage = 0;
        $newEggCode->nickname = $hatchedChar->name;
        $newEggCode->char_id = $hatchedChar->id;
        $newEggCode->dead_on = date(serverDateFormat, strtotime("+ $lifespanday days"));
        $newEggCode->hatched_on = date(serverDateFormat);
        $newEggCode->hatched_by = $hatchingSlot->activeIncubatorId;
        $newEggCode->player_id = $player->id;
        $newEggCode->is_still_alive = 1;

        /*
          $reward = new RewardIncubator();
          if ($newEggCode->char_id == 8) {
          $reward->getAsketil();
          }
         */

        //-- delegate eggclass
        if (intval($hatchingSlot->activeIncubatorId) == 1) {
            $newEggCode->eggclass = 'silver';
        } else {
            $newEggCode->eggclass = 'golden';
        }

        //-- choose default island
        $charsInThisStage = array();
        for ($environtmentId = $player->current_region; $environtmentId > 0; $environtmentId--) {
            $charsInThisStage = $charService->getCharsInStage($environtmentId);
            $limitCharsEachStage = 10;
            if (count($charsInThisStage) < $limitCharsEachStage) {
                $newEggCode->stage = $environtmentId;
                break;
            }
        }

        //-- create nickname
        $newEggCode->nickname = $hatchedChar->name . (count($charService->playerChars) + 1);

        XMI::begin();
        try {
            //-- save new egg code
            $rowId = XMI::store($newEggCode);

            //-- increment hatched egg of parent code
            if (strtoupper($newEggCode->parent) != 'FREECODE') {
                $parentCodeService = new EggCodeBusiness($newEggCode->parent);
                $parentCodeService->addChild($newEggCode->code, $newEggCode->eggclass, $newEggCode->hatched_by);
            }

            //-- update-reset hatching slot
            $hatchingSlot->isAvailable = 1;
            $hatchingSlot->isEmpty = 1;
            $hatchingSlot->activeIncubatorId = 0;
            $hatchingSlot->eggCode = '';
            $hatchingSlot->hatchingStart = 0;
            $hatchingSlot->hatchingDuration = 0;
            $hatchingSlot->hatchingEnd = 0;
            $hatchingSlot->imageToShow = '';
            $hatchingSlot->isHatching = 0;
            $hatchingSlot->isFinishWithDiamond = 0;
            $hatchingSlotService->save($hatchingSlot);

            //-- insert new char player
            $a = $newEggCode->export();
            $hatchedChar = (object) $a;

            $charService->save($hatchedChar);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();

            MyDebugging::logger($e->getMessage());
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'HatchingSlot' => HatchingSlot::fetchHatcingSlotPlayer(),
            'PlayerChars' => $charService->getAllPlayerCharacters(),
            'HatchedChar' => $hatchedChar,
            'IncubatorBalance' => Incubator_Model::fetchAllIncubatorPlayer()
        );
        echo json_encode($output);
    }

    /**
     * This function used when show popup detail char after finish incubating egg
     * The egg code already initialized before
     * only for update that eggcode object in database
     * if no abject in database will error
     *
     */
    static function updateCharacter() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();
        //$_SESSION[session_id()]['active_id'] = 1;
        $playerId = XMI::identifyRequest();
        $playerCharId = $request->params('playerCharId');

        $charService = new Character_Service();

        $eggCode = XMI::load('eggcode', $playerCharId);

        $eggCode->nickname = $request->params('nickname');
        $eggCode->stage = $request->params('stage');

        //-- prevent unconditionally condition
        if ($eggCode->player_id != $playerId) {
            return;
        }

        XMI::begin();
        try {
            //-- save new egg code
            $rowId = XMI::store($eggCode);

            $array = $eggCode->export();
            $object = (object) $array;

            $charService->save($object);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array('PlayerChars' => $charService->getAllPlayerCharacters());
        echo json_encode($output);
    }

    static function fetchAllNotifications() {
        $playerId = XMI::identifyRequest();

        $service = new Notification($playerId);

        $output = array('Notifications' => $service->fetchAll());
        echo json_encode($output);
    }

    static function infoCharacter() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //$playerId = XMI::identifyRequest();
        $charcode = $request->params('charcode');

        $charObj = XMI::findOne('eggcode', 'code=?', array($charcode));

        $output = new stdClass();
        $output->tanggal = date('Y-m-d', strtotime($charObj->dead_on));
        $output->jam = date('H:i', strtotime($charObj->dead_on));
        $output->pesan = "Hai Hatcher !! Scan atau masukkan eggcode saya " . $charObj->code . " untuk mendapatkan Emas Antam. Download link 
		https://goo.gl/Py6Kq2 (Android) 
		https://appsto.re/id/G4UOfb.i (iOS) 
		
		#hatchmarket . ";
        $output->code = $charObj->code;
        $output->eggclass = $charObj->eggclass;
        $output->hyperlink = 'http://www.hatchmarket.id';
        $output->subject = "Hatch Market";

        $output = array('SpreadInfo' => $output);
        echo json_encode($output);
    }

    static function updateUsername() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);
        $player->username = $request->params('username');

        XMI::begin();
        try {
            XMI::store($player);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array('PlayerInfo' => Player_Model::getPlayerInfo());
        echo json_encode($output);
    }

    static function Promo() {
        $file = file_get_contents(basepath . '/promo/promo.json');

        $output = json_decode($file);

        echo json_encode($output);
    }

}
