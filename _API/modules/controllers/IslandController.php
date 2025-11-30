<?php

/**
 * Island Controller
 * Controller for connecting to router
 *
 * status farming
 * 1. ready-ready to exploring
 * 2. exploring
 * 3. finished exploring - ready - waiting to destroy
 * 4. Destroying
 * 5. finish destroying, waiting to collect reward
 *
 * iwir = is working with radar
 */
class Island_Controller {

    static function fetchRegionData() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $islandService = new Island_Region($regionId, $playerId);
        $decorService = new Decoration_Service($regionId, $playerId);

        $output = array(
            'RegionData' => $islandService->fetchRegionData(),
            'DecorationData' => $decorService->fetchDecorationData(),
            'Masterpiece' => Masterpiece_Controller::fetchMasterpiece($regionId, $playerId)
                //'AttackGuard' => AttackGuard_Controller::fetchAttackGuardData($playerId, $regionId)
        );
        echo json_encode($output);
    }

    /**
     * Do Farming
     * - hanya untuk naikkan status ke explorer & destroyer
     * - yaitu status 2 dan 4
     */
    static function doFarming() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $charId = intval($request->params('charId'));
        $target = $request->params('target');
        $nextFarmingStatus = 1;

        //-- destroyer / explorer
        $farmingType = $request->params('farmingType');

        //-- proses validasi
        $charService = new Character_Service($playerId);
        $test = $charService->getPlayerChar($charId);
        if (intval($test->id) <= 0) {
            return false;
        }

        $islandService = new Island_Region($regionId, $playerId);
        $regionData = $islandService->fetchRegionData();
        $regionData2 = (array) $regionData;
        $actionTarget = (object) $regionData2[$target];

        //-- inject validasi saat increment status
        if ($farmingType == 'destroyer') {
            $nextFarmingStatus = 4;
        }
        if ($farmingType == 'explorer') {
            $nextFarmingStatus = 2;
        }

        //-- get cgar data master
        //$charService = new Character_Service();
        $character = $charService->getPlayerChar($charId);

        //-- identify farming status
        /* $farmingStatus = $actionTarget->farmingStatus + 1;
          if ($farmingStatus > 5) {
          $farmingStatus = 1;
          } */

        //-- validasi agar char yang sama gak kerja double
        $isCharWorking = $islandService->checkIsCharWorking($charId);
        if ($isCharWorking === true) {
            return false;
        }

        //-- normalisasi status
        $actionTarget->farmingStatus = $nextFarmingStatus;
        $actionTarget->isWorking = 1;
        $actionTarget->startWorkingOn = date(clientDateFormat);
        $actionTarget->finishWorkingOn = date(clientDateFormat, strtotime("+" . $character->action->duration));
        $actionTarget->isFinishWithDiamond = 0;
        $actionTarget->workingSpan = $character->action->duration;
        $actionTarget->iwir = 0;
        $actionTarget->workingPlayerCharId = $character->id;

        XMI::begin();
        try {
            //-- increase total working char
            $eggcodeObj = XMI::load('eggcode', $actionTarget->workingPlayerCharId);
            $eggcodeObj->w_t += 1;
            XMI::store($eggcodeObj);

            //-- simpan farming data
            $islandService->saveFarmingTarget($actionTarget, $target);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array('RegionData' => $islandService->fetchRegionData());
        echo json_encode($output);
    }

    /**
     * Controller untuk menghapus char yang ada di island
     */
    static function sendCharToHeaven() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $playerCharId = $request->params('playerCharId');

        $charService = new Character_Service($playerId);
        $monster = $charService->getPlayerChar($playerCharId);
        if (intval($monster->ibm) === 1) {
            return false;
        }

        XMI::begin();
        try {
            $isSuccess = XMI::exec("UPDATE eggcode 
			SET dead_on=?, is_still_alive=0
			WHERE id=? AND player_id=?", array(
                        date(serverDateFormat),
                        $playerCharId,
                        $playerId
            ));

            if ($isSuccess) {
                $charService->deleteChar($playerCharId);
            }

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

    /**
     * Finish now
     * - untuk increase status jadi 3 atau 5
     */
    static function finishNowFarming() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $target = $request->params('target');

        $nextFarmingStatus = 1;

        $islandService = new Island_Region($regionId, $playerId);
        $regionData = $islandService->fetchRegionData();
        $regionData2 = (array) $regionData;
        $actionTarget = (object) $regionData2[$target];

        //-- identify farming status
        /* $farmingStatus = $actionTarget->farmingStatus + 1;
          if ($farmingStatus > 5) {
          $farmingStatus = 1;
          } */

        if (intval($actionTarget->farmingStatus) == 2) {
            $nextFarmingStatus = 3;
        }
        if (intval($actionTarget->farmingStatus) == 4) {
            $nextFarmingStatus = 5;
        }

        //-- perhitungan berapa remaining diamond  ; 1 jam = 1 diamond
        $endtime = strtotime($actionTarget->finishWorkingOn);
        $oneHour = 3600;
        $timeLeft = $endtime - time();
        $remainingDiamond = ceil($timeLeft / $oneHour);

        //-- ambil data player
        $player = XMI::load('player', $playerId);

        //-- lakukan validasi diamond si player cukup gak ?
        if ($player->diamonds < $remainingDiamond) {
            return false;
        }

        //-- jika biar gak error, belum diketahui tersangkanya.
        if ($remainingDiamond <= 0) {
            $remainingDiamond = 0;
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
        $blnc->description = 'farming finish now ';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $remainingDiamond;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- pengurangan saldo player
        $player->diamonds -= (int) $remainingDiamond;

        //-- normalisasi, kondisi status gak char yang lagi action
        $actionTarget->farmingStatus = $nextFarmingStatus;
        $actionTarget->isWorking = 0;
        $actionTarget->startWorkingOn = 0;
        $actionTarget->finishWorkingOn = 0;
        $actionTarget->isFinishWithDiamond = 1;
        //$actionTarget->workingPlayerCharId = 0;
        $actionTarget->workingSpan = '0 hours';

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan farming data
            $islandService->saveFarmingTarget($actionTarget, $target);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'RegionData' => $islandService->fetchRegionData(),
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    
    ## 2017-07-11
    ## ada pergantian fungsi char, specialitu gnupi ditukar dengan speciality starkad
    static function colectFarmingReward() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $target = $request->params('target');

        $islandService = new Island_Region($regionId, $playerId);
        $regionData = $islandService->fetchRegionData();
        $actionTarget = $regionData->$target;

        //-- inject biar gak error aja, belum jelas tersangkanya
        if ($actionTarget->farmingStatus != 5) {
            return false;
        }

        //-- identify farming status
        /* $farmingStatus = $actionTarget->farmingStatus + 1;
          if ($farmingStatus > 5) {
          $farmingStatus = 1;
          } */

        $actionTarget->farmingStatus = 1;
        $actionTarget->isWorking = 0;
        $actionTarget->startWorkingOn = 0;
        $actionTarget->finishWorkingOn = 0;
        $actionTarget->isFinishWithDiamond = 1;
        //$actionTarget->workingPlayerCharId = 0;
        $actionTarget->workingSpan = '0 hours';

        //-- kalkulasi berapa dapat coinnya
        $rewardCoin = $islandService->getRandomCoin($target);
        $player = XMI::load('player', $playerId);
        $player->coins += $rewardCoin;

        //-- inject 2017-01-10
        $player->c_f += $rewardCoin;

        $info = "You get $rewardCoin coins";

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = intval($player->coins) + intval($rewardCoin);
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = $player->diamonds;
        $blnc->description = 'farming get coin region-' . $regionId . ' ' . $target;
        $blnc->ctype = 'coin';
        $blnc->cvalue = $rewardCoin;
        $blnc->cflow = 'plus';
        XMI::store($blnc);
        //-- ##
        //

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //--** jalankan speciality : gnupi, thorod, eos
            $playerChar = XMI::load('eggcode', $actionTarget->workingPlayerCharId);

            //-- thorod dapet decor
            if ($playerChar->char_id == 3 && $playerChar->s_tc == 0) {
                //-- randomize what decor will player get
                $randomId = rand(1, 20);
                $decorServ = new Decoration_Model();
                $decorMaster = $decorServ->getDecor($randomId);

                //-- save decor in inventory
                $invSlotServ = new InventorySlot($player->id);
                $invSlotServ->addItemDecor($decorMaster->id);

                //-- update s_tc biar gak bisa claim lagi
                $playerChar->s_tc += 1;
                XMI::store($playerChar);
                $charService = new Character_Service();
                $a = $playerChar->export();
                $oChar = (object) $a;
                $charService->save($oChar);

                //-- update info
                $info .= " and " . $decorMaster->name . " from " . $playerChar->nickname . ". Check your inventory.";
            }

            //-- eos dan gnupi dapet diamond 
            //-- speciality gnupi di ganti dengan starkad
            if ($playerChar->char_id == 5 || $playerChar->char_id == 7) {
                //-- randomize diamond that player will get

                $randomDiamond = 1;
                if (strtolower($playerChar->eggclass) === 'golden') {
                    $randomDiamond = rand(1, 3);
                }

                //-- update player data in db
                $player->diamonds += $randomDiamond;
                XMI::store($player);

                //-- update info
                $info .= " and $randomDiamond diamonds from " . $playerChar->nickname;

                //-- ## Inject Balance
                $blnc = XMI::dispense('balance');
                $blnc->transon = date(serverDateFormat);
                $blnc->player_id = $player->id;
                $blnc->username = $player->username;
                $blnc->coin_before = $player->coins;
                $blnc->coin_after = $player->coins;
                $blnc->diamond_before = $player->diamonds;
                $blnc->diamond_after = $player->diamonds + $randomDiamond;
                $blnc->description = 'bonus diamond char-' . $playerChar->char_id;
                $blnc->ctype = 'diamond';
                $blnc->cvalue = $randomDiamond;
                $blnc->cflow = 'plus';
                XMI::store($blnc);
                //-- ##
            //
                
                
                }
            //--**
            //
            
            //-- simpan farming data
            $islandService->saveFarmingTarget($actionTarget, $target);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'RegionData' => $islandService->fetchRegionData(),
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'Info' => $info
        );
        echo json_encode($output);
    }

    static function purchasingDecoration() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $decorPrice = 5;

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $itemDecoration = (array) $request->params('decorItem');
        $itemDecoration = (object) $itemDecoration;

        $player = XMI::load('player', $playerId);
        $decorService = new Decoration_Service($regionId, $playerId);
        $invSlotService = new InventorySlot($playerId);

        //-- swap item from island to inventory slot if player choose path that contains decor item
        $isPathContainsItem = false;
        $thisRegionDecorData = $decorService->fetchDecorationData();
        $decorToMove = array();
        foreach ($thisRegionDecorData as $key => $value) {
            $thisDecor = (object) $value;
            $newPath = (object) $itemDecoration->path;
            $oldPath = (object) $thisDecor->path;
            if ($newPath->id == $oldPath->id) {
                $isPathContainsItem = true;
                $decorToMove = $thisDecor;
            }
        }

        //-- jika decor diletakin di path baru, maka naikkan envi point
        if (!$isPathContainsItem) {
            $player->envi_point += 50;
        }


        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($decorPrice);
        $blnc->description = 'purchase decor ';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $decorPrice;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //
       
       
        //-- kurangi saldo diamond sesuai dengan harga decor
        $player->diamonds -= $decorPrice;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan data inventory slot / swap
            if ($isPathContainsItem) {
                $decoritem = (object) $decorToMove->decorItem;
                $a = $invSlotService->addItemDecor($decoritem->id);
            }

            //-- simpan data decor di region ini
            $decorService->saveDecorToEnvirontment($itemDecoration);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'InventorySlotData' => $invSlotService->fetchAllData(),
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'DecorationData' => $decorService->fetchDecorationData(),
            'isPathContainsItem' => $isPathContainsItem,
            'decorToMove' => $a
        );
        echo json_encode($output);
    }

    static function purchasingIsland() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $futureRegionId = $request->params('regionId');

        //-- tarik data player info
        $player = XMI::load('player', $playerId);

        //-- ambil data island yang mau dibeli

        $islandService = new Island_Region($futureRegionId, $playerId);
        $regionToBuy = $islandService->getMasterData();

        //-- validasi cukup gak diamondnya
        if (intval($player->diamonds) < intval($regionToBuy->price->value)) {
            return false;
        }

        //-- validasi ep
        if (intval($player->envi_point) < intval($regionToBuy->requiredEP)) {
            return false;
        }

        //-- naikkan current region
        $player->current_region = $futureRegionId;
        $player->maxPopulation += 10;


        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($regionToBuy->price->value);
        $blnc->description = 'expand island id-' . $futureRegionId;
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $regionToBuy->price->value;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kurangi saldo
        $player->diamonds -= $regionToBuy->price->value;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array('PlayerInfo' => Player_Model::getPlayerInfo());
        echo json_encode($output);
    }

    static function fetchSpecialityChar() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $eggcode = strtoupper($request->params('eggcode'));
        $csp = new Character_Speciality($eggcode);

        $output = array('SpecialityData' => $csp->fetchSpecialityActionInfo());
        echo json_encode($output);
    }

    static function claimingSpeciality() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $eggcode = strtoupper($request->params('cd'));
        $specialityName = $request->params('sn');

        $injectionTarget = $request->params('it');

        //$info = '';
        $csp = new Character_Speciality($eggcode);
        $csp->injectionTarget = $injectionTarget;
        $info = $csp->fetchBonusSpeciality($specialityName);

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'Info' => $info
        );
        echo json_encode($output);
    }

    static function purchaseFiveInventorySlot() {
        $app = \Slim\Slim::getInstance();
        //$request = $app->request();
        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);

        $price = 20;
        $invSlotService = new InventorySlot($playerId);
        $totalAvailableSlot = $invSlotService->getTotalAvailableSlot();

        if ($totalAvailableSlot == 25) {
            return false;
        }

        //-- cek diamond player
        if (intval($player->diamonds) < $price) {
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
        $blnc->diamond_after = intval($player->diamonds) - intval($price);
        $blnc->description = 'purchase inventory slot';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kalkulasi pengurangan diamond player
        $player->diamonds -= $price;

        XMI::begin();
        try {
            //-- simpan data player
            XMI::store($player);

            //-- simpan data icubator slot
            $invSlotService->purchaseFiveSlot();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'InventorySlot' => $invSlotService->inventorySlotPlayer
        );
        echo json_encode($output);
    }

    static function purchasingEquipment() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);
        $eqId = $request->params('eqId');

        //-- ambil data equipment
        $eqServ = new Equipment_Model();
        $eqitem = $eqServ->getEquipment($eqId);

        //-- ambil data inventory slot
        $invSlotService = new InventorySlot($playerId);
        $totalAvailableSlot = $invSlotService->getTotalAvailableSlot();
        $totalItemInSlot = $invSlotService->getTotalItemInSlot();

        //-- validasi saldo player cukup gak
        if (intval($player->diamonds) < intval($eqitem->price)) {
            return false;
        }

        //-- validasi ada tempat di inventory
        if ($totalAvailableSlot <= $totalItemInSlot) {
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
        $blnc->diamond_after = intval($player->diamonds) - intval($eqitem->price);
        $blnc->description = 'purchase equipment item-' . $eqId;
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $eqitem->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- jika semua ok, lakukan kalkulasi pengurangan diamond
        $player->diamonds -= intval($eqitem->price);
        if (intval($player->diamonds) < 0) {
            return false;
        }

        XMI::begin();
        try {
            //-- simpan data player
            XMI::store($player);

            //-- simpan equipment di inventory
            $invSlotService->addItemEquipment($eqId);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'InventorySlot' => $invSlotService->inventorySlotPlayer
        );
        echo json_encode($output);
    }

    /**
     * untuk penggunaan slot item inventory
     * jenis item life injection
     */
    static function useItemLifeInjection() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $invslotId = $request->params('invslotId');
        $it = $request->params('it');
        $dayAmount = 0;

        //-- ambil data invetory
        $invSlotService = new InventorySlot($playerId);
        $slot = $invSlotService->getInventorySlot($invslotId);
        switch ($slot->eqId) {
            case 1 :
                $dayAmount = 3;
                break;
            case 2 :
                $dayAmount = 2;
                break;
            case 3 :
                $dayAmount = 1;
                break;
        }
        $targetCharObj = XMI::findOne('eggcode', 'code = ? AND player_id = ?', array(
                    $it,
                    $playerId
        ));
        $targetCharObj->dead_on = date(serverDateFormat, strtotime($targetCharObj->dead_on . " + $dayAmount days"));

        $info = $targetCharObj->nickname . " got $dayAmount days additional life.";

        XMI::begin();
        try {
            //-- simpan charcode di db
            XMI::store($targetCharObj);

            //-- simpan charcode di folder player
            $charService = new Character_Service($targetCharObj->player_id);
            $array = $targetCharObj->export();
            $object = (object) $array;
            $charService->save($object);

            //-- normalisasi kosongkan dan simpan slot inventory
            $slot->isEmpty = 1;
            $slot->isAvailable = 1;
            $slot->eqId = 0;
            $slot->contentType = 'none';
            $invSlotService->save($slot);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'Info' => $info,
            'test' => $invslotId
        );
        echo json_encode($output);
    }

    /**
     * untuk penggunaan slot item inventory
     * jenis item portal
     */
    static function useItemPortal() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $invslotId = $request->params('invslotId');
        $it = $request->params('it');
        $rId = $request->params('rId');

        //-- ambil data invetory
        $invSlotService = new InventorySlot($playerId);
        $slot = $invSlotService->getInventorySlot($invslotId);
        if ($slot->eqId != 4) {
            return false;
        }

        //-- fetch data char , ubah stage nya
        $targetCharObj = XMI::findOne('eggcode', 'code = ? AND player_id = ?', array(
                    $it,
                    $playerId
        ));
        $oldRegionId = $targetCharObj->stage;
        $targetCharObj->stage = $rId;

        //-- inject validasi masterpiece
        if (intval($targetCharObj->ibm) === 1) {
            return false;
        }

        //-- fetch island data
        $isleServ = new Island_Region($rId, $playerId);
        $island = $isleServ->getMasterData();

        $info = $targetCharObj->nickname . " moved to " . $island->name;

        XMI::begin();
        try {
            //-- simpan charcode di db
            XMI::store($targetCharObj);

            //-- jika char lagi kerja, maka di batalkan;
            $islandService = new Island_Region($oldRegionId, $playerId);

            //-- check di mana dia lagi kerja
            foreach ($islandService->regionData as $key => $value) {
                $value = (object) $value;
                if ($value->isWorking == 1 && $value->workingPlayerCharId == $targetCharObj->id) {
                    $value->farmingStatus -= 1;
                    $value->isWorking = 0;
                    $value->startWorkingOn = 0;
                    $value->finishWorkingOn = 0;
                    $value->isFinishWithDiamond = 0;
                    $value->workingPlayerCharId = 0;
                    $value->workingSpan = '0 hours';

                    $islandService->saveFarmingTarget($value, $key);
                    break;
                }
            }


            //-- simpan charcode di folder player
            $charService = new Character_Service($targetCharObj->player_id);
            $array = $targetCharObj->export();
            $object = (object) $array;
            $charService->save($object);

            //-- normalisasi kosongkan dan simpan slot inventory
            $slot->isEmpty = 1;
            $slot->isAvailable = 1;
            $slot->eqId = 0;
            $slot->contentType = 'none';
            $invSlotService->save($slot);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array('Info' => $info);
        echo json_encode($output);
    }

    /**
     * untuk penggunaan slot item inventory
     * jenis item explorer : gold radar. stone radar, lucky seed
     */
    static function useItemExplorer() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $constant = new stdClass();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $invslotId = $request->params('invslotId');
        $rId = $request->params('rId');
        $tn = '';

        //-- ambil data inventory
        $invSlotService = new InventorySlot($playerId);
        $slot = $invSlotService->getInventorySlot($invslotId);
        switch ($slot->eqId) {
            case 5 :
                $tn = 'wood';
                break;
            case 6 :
                $tn = 'gold';
                break;
            case 7 :
                $tn = 'stone';
                break;
        }

        //-- fetch island data
        $isleServ = new Island_Region($rId, $playerId);
        $regionData = $isleServ->fetchRegionData();
        $regionData2 = (array) $regionData;
        $actionTarget = (object) $regionData2[$target];

        //-- simpan data farming
        $actionTarget->farmingStatus = 2;
        $actionTarget->isWorking = 1;
        $actionTarget->startWorkingOn = date(clientDateFormat);
        $actionTarget->finishWorkingOn = date(clientDateFormat, strtotime("+4 hours"));
        $actionTarget->isFinishWithDiamond = 0;
        $actionTarget->workingSpan = '4 HOURS';
        $actionTarget->iwir = 1;
        $actionTarget->workingPlayerCharId = 0;
        $isleServ->saveFarmingTarget($actionTarget, $tn);

        //-- normalisasi kosongkan dan simpan slot inventory
        $slot->isEmpty = 1;
        $slot->isAvailable = 1;
        $slot->eqId = 0;
        $slot->contentType = 'none';
        $invSlotService->save($slot);

        $output = array('Info' => $info);
        echo json_encode($output);
    }

    /**
     *
     */
    static function useItemDecoration() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $invslotId = $request->params('invslotId');
        $regionId = $request->params('rId');
        //$dt = $request->params('dt');

        $itemDecoration = (array) $request->params('dt');
        $itemDecoration = (object) $itemDecoration;

        $player = XMI::load('player', $playerId);
        $decorService = new Decoration_Service($regionId, $playerId);
        $invSlotService = new InventorySlot($playerId);

        //-- hapus item di slot tsb
        $slot = $invSlotService->getInventorySlot($invslotId);
        $slot->isEmpty = 1;
        $slot->isAvailable = 1;
        $slot->activeDecorId = 0;
        $slot->contentType = 'none';
        $invSlotService->save($slot);

        //-- swap item from island to inventory slot if player choose path that contains decor item
        $isPathContainsItem = false;
        $thisRegionDecorData = $decorService->fetchDecorationData();
        $decorToMove = array();
        foreach ($thisRegionDecorData as $key => $value) {
            $thisDecor = (object) $value;
            $newPath = (object) $itemDecoration->path;
            $oldPath = (object) $thisDecor->path;
            if ($newPath->id == $oldPath->id) {
                $isPathContainsItem = true;
                $decorToMove = $thisDecor;
            }
        }

        //-- jika decor diletakin di path baru, maka naikkan envi point
        if (!$isPathContainsItem) {
            $player->envi_point += 50;
        }

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan data inventory slot / swap
            if ($isPathContainsItem) {
                $decoritem = (object) $decorToMove->decorItem;
                $a = $invSlotService->addItemDecor($decoritem->id);
            }

            //-- simpan data decor di region ini
            $decorService->saveDecorToEnvirontment($itemDecoration);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }

        $output = array(
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'InventorySlot' => $invSlotService->inventorySlotPlayer,
            'DecorationData' => $decorService->fetchDecorationData()
        );
        echo json_encode($output);
    }

    /**
     * untuk memberikan data decor player untuk keperluan attack
     * 2017-07-10 testing sementara
     */
    static function fetchSpecificPlayerDecoration() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = $request->params('pid');
        $regionId = $request->params('rid');

        $decorService = new Decoration_Service($regionId, $playerId);

        $output = array(
            'DecorationData' => $decorService->fetchDecorationData()
        );
        echo json_encode($output);
    }

}
