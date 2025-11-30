<?php

/**
 * All About Minigame
 */
class MinigameController {

    public static function fetchData() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $minigameService = new Minigame_Service($regionId, $playerId);

        //-- cek golden helper
        $goldenchar = new stdClass();
        $charService = new Character_Service();
        $playerChars = $charService->getAllPlayerCharacters();
        $temp = array();
        if (count($playerChars) > 0) {
            foreach ($playerChars as $value) {
                if ($value->eggclass == 'golden' && $value->stage == $regionId) {
                    $goldenchar = $value;

                    $temp[] = $value->char_id;
                }
            }
        }

        $gcid = 0;
        if (count($temp) > 0) {
            $idx = rand(0, count($temp) - 1);
            $gcid = $temp[$idx];
        }

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'Settings' => $minigameService->getSetings(),
            'GoldenHelper' => $gcid
        );
        echo json_encode($output);
    }

    /**
     * sess digunakan agar mencegah claim reward menang bisa lebih dari sekali
     */
    public static function useEnergy() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $player = XMI::load('player', $playerId);
        $minigameService = new Minigame_Service($regionId, $playerId);

        $totalEnergy = intval($minigameService->minigameData->totalEnergy);
        if ($totalEnergy < 1) {
            return false;
        }

        $tempEnergy = $totalEnergy - 1;
        if ($tempEnergy == 4) {
            $minigameService->minigameData->startCountdown = date(clientDateFormat);
        }

        $minigameService->minigameData->sess = $minigameService->generateSession();
        $minigameService->minigameData->lastUsed = date(clientDateFormat);
        $minigameService->minigameData->totalEnergy = $tempEnergy;
        //$minigameService->save();
        //
        
        //-- prevent rooted device playing game
        if (intval($player->is_rooted) === 1) {
            return false;
        }

        $dangerous = array(5613, 5800, 858, 4498, 2653, 1489, 1784, 4449);
        if (in_array($playerId, $dangerous)) {
            return true;
        }

        XMI::begin();
        try {

            $player->mg_log = date(serverDateFormat);

            //-- save player data
            XMI::store($player);

            //-- simpan minigame data
            $minigameService->save();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        XMI::broadcastMessage($player->username . ' is playing mini game.');

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    public static function submitScore() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $player = XMI::load('player', $playerId);

        $minigameService = new Minigame_Service($regionId, $playerId);
        //$settings = $minigameService->getSetings();
        // $totalTime = intval($request->params('totalTime'));
        // $reward = intval($settings->productsPrice->reward);
        // $stage = $regionId;
        $sess = $request->params('sess');

        $minigamedata = $minigameService->minigameData;
        $sessid = $minigamedata->sess;

        //-- perhitungan minigame score
        $record = new Minigame_Record($sessid, $regionId);
        $totalTime = intval($record->data->totalTime);

        //-- validasi session
        if ($sess != $minigameService->minigameData->sess || $totalTime <= 0) {
            return false;
        }

        //-- inject to prevent speed hack
        if ($totalTime < 80 && $player->tester == 0) {
            $hackdetection = XMI::dispense('hackdetection');
            $hackdetection->player_id = $playerId;
            $hackdetection->totaltime = $totalTime;
            XMI::store($hackdetection);
            return false;
        }

        //-- inject to prevent rooted device winning the game;
        if (intval($player->is_rooted) === 1) {
            return false;
        }

        //-- tambahkan reward coin untuk player
        /* $player->diamonds = intval($player->diamonds) + $reward;
          $player->mg_win = intval($player->mg_win) + 1; */

        //-- update score minigame
        $lastScore = intval($minigameService->minigameData->bestTime);
        if ($lastScore > $totalTime || $lastScore == 0) {
            $minigameService->minigameData->bestWave = $regionId;
            $minigameService->minigameData->bestTime = $lastScore;

            $player->mg_score = $totalTime;
            $player->mg_stage = $regionId;
        }

        //-- setelah reward minigame
        $serviceReward = new Minigame_Reward($playerId);
        $rewardObject = $serviceReward->getRandomReward();
        $record->data->reward = $rewardObject;

        //-- simpan di database minigamescore
        $minigamescore = XMI::dispense('minigamescore');
        $minigamescore->player_id = $player->id;
        $minigamescore->username = $player->username;
        $minigamescore->stage = $regionId;
        $minigamescore->timescore = $record->data->totalTime;
        $minigamescore->datetime = date(serverDateFormat);
        $minigamescore->sessid = $sessid;
        $minigamescore->reward = $rewardObject->name;

        XMI::begin();
        try {
            //-- save player data
            // XMI::store($player);
            //-- simpan minigamescore
            XMI::store($minigamescore);

            $record->saveData();

            //-- simpan minigame data
            //-- jangan di generate dulu
            $minigameService->minigameData->sess = $minigameService->generateSession();

            $minigameService->save();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'counter' => $record->data->totalTime,
            'sessid' => $sessid,
            'reward' => $rewardObject
        );
        echo json_encode($output);
    }

    static function checkIsDeviceRooted() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $isRooted = intval($request->params('rooted'));

        XMI::begin();
        try {
            XMI::exec("UPDATE player SET is_rooted =? WHERE id = ?", array(
                $isRooted,
                $playerId
            ));
            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();
    }

    static function hackingtools() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $hackingtools = XMI::dispense('hackingtools');
        $hackingtools->player_id = $playerId;
        $hackingtools->name = $request->params('name');
        $hackingtools->datetime = date(serverDateFormat);

        XMI::begin();
        try {
            XMI::store($hackingtools);
            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();
    }

    public static function refillEnergy() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $player = XMI::load('player', $playerId);

        $minigameService = new Minigame_Service($regionId, $playerId);
        $settings = $minigameService->getSetings();
        $price = intval($settings->productsPrice->refill);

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
        $blnc->description = 'minigame refill energy';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kurangi diamond player
        $player->diamonds = intval($player->diamonds) - $price;

        //-- tambahkan energi player jadi 5
        $minigameService->minigameData->lastUsed = date(clientDateFormat);
        $minigameService->minigameData->totalEnergy = 5;
        $minigameService->minigameData->startCountdown = date(clientDateFormat);

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan minigame data
            $minigameService->save();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    public static function continueWave() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = intval($request->params('regionId'));

        $player = XMI::load('player', $playerId);
        $minigameService = new Minigame_Service($regionId, $playerId);
        $settings = $minigameService->getSetings();
        $price = intval($settings->productsPrice->continueWave);

        $minigamedata = $minigameService->minigameData;
        $sessid = $minigamedata->sess;
        $targetLeft = intval($request->params('targetLeft'));
        $waveNo = intval($request->params('waveNo'));
        $record = new Minigame_Record($sessid, $regionId);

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
        $blnc->description = 'minigame continue wave';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kurangi diamond player
        $player->diamonds = intval($player->diamonds) - $price;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            $record->addContinueLog($waveNo, $targetLeft);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'countdown' => $record->data->timeLeft,
            'counter' => $record->data->totalTime,
        );
        echo json_encode($output);
    }

    public static function finishWave() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = intval($request->params('regionId'));
        $waveNo = intval($request->params('waveNo'));
        $isCompleted = intval($request->params('isCompleted'));
        $startWave = intval($request->params('start'));
        $end = intval($request->params('end'));
        $targetLeft = intval($request->params('targetLeft'));

        $minigameService = new Minigame_Service($regionId, $playerId);
        $minigamedata = $minigameService->minigameData;

        $sessid = $minigamedata->sess;

        $waveLog = new stdClass();
        $waveLog->name = "Wave " . $waveNo;
        $waveLog->totalTime = ($end - $startWave);
        $waveLog->startTime = date(serverDateFormat, $startWave);
        $waveLog->finishTime = date(serverDateFormat, $end);
        $waveLog->isCompleted = $isCompleted;
        $waveLog->targetLeft = $targetLeft;

        $record = new Minigame_Record($sessid, $regionId);
        $record->addWaveLog($waveLog);
        //$record->data->timeLeft = intval($record->data->timeLeft) - intval($waveLog->totalTime);
        //$record->saveData();
        //-- inject to prevent finished each wave
        if (intval($waveLog->totalTime) < 10 && $isCompleted == 1) {
            return false;
        }


        if ($waveNo == 5) {
            $record->data->isComplete = 1;
            $record->saveData();
        }

        $output = array(
            'countdown' => $record->data->timeLeft,
            'counter' => $record->data->totalTime,
            'sessid' => $sessid,
            'wave' => $record->data->stage
        );
        echo json_encode($output);
    }

    public static function timer() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();

        $regionId = intval($request->params('regionId'));
        $startWave = intval($request->params('start'));

        //$waveNo = intval($request->params('waveNo'));
        //$counter = intval($request->params('counter'));
        //$countdown = intval($request->params('countdown'));

        $minigameService = new Minigame_Service($regionId, $playerId);
        //$settings = $minigameService->getSetings();
        $minigamedata = $minigameService->minigameData;

        //$timePerWave = intval($settings->speedGame->duration);
        $sessid = $minigamedata->sess;

        $record = new Minigame_Record($sessid, $regionId);
        $lastTimer = intval($record->data->totalTime);
        $timeLeft = intval($record->data->timeLeft);

        $now = time();
        $counter = $lastTimer + ($now - $startWave);
        $countdown = $timeLeft - ($now - $startWave);

        if ($startWave == 0) {
            $startWave = $now - 1;
            $countdown = $timeLeft - 1;
            $counter = $lastTimer + 1;
        }

        $record->saveData();

        $output = array(
            'start' => $startWave,
            'end' => $now,
            'countdown' => $countdown,
            'counter' => $counter,
            'sessid' => $sessid,
            'wave' => $record->data->stage,
            'end' => $now,
            'lastTimer' => $lastTimer,
            'timeLeft' => $timeLeft
        );
        echo json_encode($output);
    }

    public static function claimReward() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $sessid = $request->params('sess');
        //$isClaimed = intval($request->params('isClaimed'));


        $minigameService = new Minigame_Service($regionId, $playerId);

        $record = new Minigame_Record($sessid, $regionId, $playerId);

        //-- inject biar gak double
        if (intval($record->data->reward->isClaimed) === 1) {
            return false;
        }
        $record->data->reward->isClaimed = 1;
        $record->saveData();
        //-- eksekusi reward
        $rewardObject = $record->data->reward;

        switch ($rewardObject->name) {
            case 'decoration':
                //-- eksekusi ke inventory player
                $inslotService = new InventorySlot($playerId);
                $inslotService->addItemDecor($rewardObject->id);
                break;
            case 'incubator':
                $service = new Incubator_Service($playerId);
                $incubator = $service->getIncubator(2);
                $incubator->playerHave = intval($incubator->playerHave) + 1;
                $service->save($incubator);
                break;
            case 'detector':
                $invSlotService = new InventorySlot($playerId);
                $invSlotService->addItemEquipment($rewardObject->id);
                break;
            case 'pellet':
                $invSlotService = new InventorySlot($playerId);
                $invSlotService->addItemEquipment($rewardObject->id);
                break;
            case 'diamond':
                $player = XMI::load('player', $playerId);
                $price = 10;
                
                //-- ## Inject Balance
                $blnc = XMI::dispense('balance');
                $blnc->transon = date(serverDateFormat);
                $blnc->player_id = $player->id;
                $blnc->username = $player->username;
                $blnc->coin_before = $player->coins;
                $blnc->coin_after = $player->coins;
                $blnc->diamond_before = $player->diamonds;
                $blnc->diamond_after = intval($player->diamonds) + intval($price);
                $blnc->description = 'minigame get diamond';
                $blnc->ctype = 'diamond';
                $blnc->cvalue = $price;
                $blnc->cflow = 'plus';
                XMI::store($blnc);
                //-- ##
                //
        
                $player->diamonds = intval($player->diamonds) + 10;
                XMI::store($player);
                break;
        }

        $output = array(
            'MinigameData' => $minigameService->minigameData,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'record' => $record->data
        );
        echo json_encode($output);
    }

}

/**
 * Minigame Record
 */
class Minigame_Record {

    var $playerId = 0;
    var $directoryPath = '';
    var $filePath = '';
    var $data = stdClass;
    var $sessid = '';
    var $regionId = 0;

    function __construct($sessid, $regionId, $playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }
        $this->regionId = intval($regionId);
        $this->sessid = $sessid;

        //-- cek folder minigame record
        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/minigame-record';
        if (!is_dir($directoryPath)) {
            mkdir($directoryPath);
        }

        $getDate = function($sessid) {
            $tahun = substr($sessid, 0, 4);
            $bulan = substr($sessid, 4, 2);
            $hari = substr($sessid, 6, 2);
            return $tahun . '-' . $bulan . '-' . $hari;
        };
        $todayDir = $directoryPath . '/' . $getDate($sessid);
        if (!is_dir($todayDir)) {
            mkdir($todayDir);
        }

        //-- cek folder player ada gak
        $playerDir = $todayDir . '/' . $this->playerId;
        if (!is_dir($playerDir)) {
            mkdir($playerDir);
        }

        $filename = $this->regionId . '-' . $sessid . '.json';
        $this->directoryPath = $playerDir;
        $this->filePath = $this->directoryPath . '/' . $filename;

        if (!is_file($this->filePath)) {
            $this->createNewRecord();
        }

        $this->data = json_decode(file_get_contents($this->filePath));
    }

    private function createNewRecord() {
        $minigameService = new Minigame_Service($this->regionId, $this->playerId);
        $settings = $minigameService->getSetings();
        $timePerWave = intval($settings->speedGame->duration);

        $continueLog = new stdClass();
        $continueLog->total = 0;
        $continueLog->data = array();

        $obj = new stdClass();
        $obj->sessid = $this->sessid;
        $obj->waveLog = array();
        $obj->continueLog = $continueLog;
        $obj->totalTime = 0;
        $obj->isComplete = 0;
        $obj->stage = $this->regionId;
        $obj->timeLeft = $timePerWave;
        $obj->reward = new stdClass();

        file_put_contents($this->filePath, json_encode($obj, JSON_PRETTY_PRINT));
    }

    public function saveData() {
        file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT));
    }

    public function addWaveLog($log) {
        $waveLogs = array_values($this->data->waveLog);
        $waveLogs[] = $log;

        $this->data->waveLog = $waveLogs;
        $this->data->totalTime = intval($this->data->totalTime) + intval($log->totalTime);
        $this->data->timeLeft = intval($this->data->timeLeft) - intval($log->totalTime);

        file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT));
    }

    public function addContinueLog($waveNo, $targetLeft) {
        $log = new stdClass();
        $log->wave = intval($waveNo);
        $log->targetLeft = intval($targetLeft);
        $log->continueOn = date(serverDateFormat);

        $minigameService = new Minigame_Service($this->regionId, $this->playerId);
        $settings = $minigameService->getSetings();
        $bonusTime = intval($settings->speedGame->continueWave);

        $continueLog = $this->data->continueLog;

        $logdata = array_values($continueLog->data);
        $logdata[] = $log;

        $continueLog->data = $logdata;
        $continueLog->total = intval($continueLog->total) + 1;

        $this->data->continueLog = $continueLog;
        $this->data->timeLeft = intval($this->data->timeLeft) + $bonusTime;
        file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT));
    }

}

/**
 * Minigame Reward
 * @param {int} $PlayerId
 */
class Minigame_Reward {

    var $playerId = 0;
    var $randomReward = '';

    public function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }
    }

    public function getRandomReward($customReward = null) {
        /* Ada 5 jenis hadiah : 
         * 
         * decoration : 80% (Random)
         * pellet : 1% (equipment id = 3)
         * incubator : 3% (id = 2)
         * detector : 15% (Random equipment [5, 6, 7]
         * diamond : 1% (10 diamond)
         * 
         */

        $rewardData = array();

        //-- decoration
        for ($i = 0; $i < 80; $i++) {
            $rewardData[] = 'decoration';
        }

        //-- pellet
        for ($i = 0; $i < 1; $i++) {
            $rewardData[] = 'pellet';
        }

        //-- incubator
        for ($i = 0; $i < 3; $i++) {
            $rewardData[] = 'incubator';
        }

        //-- detector
        for ($i = 0; $i < 15; $i++) {
            $rewardData[] = 'detector';
        }

        //-- diamond
        for ($i = 0; $i < 1; $i++) {
            $rewardData[] = 'diamond';
        }

        shuffle($rewardData);

        $id = array_rand($rewardData, 1);
        $rewardName = $rewardData[$id];
        if ($customReward != null) {
            $rewardName = $customReward;
        }

        //-- setelah dapet reward name, lakukan pengacakan di reward
        $rewardObj = new stdClass();
        switch ($rewardName) {
            case 'decoration':
                $decorationData = range(1, 20);
                $decorId = array_rand($decorationData, 1);
                $decorService = new Decoration_Model();
                $decorObj = $decorService->getDecor($decorId);
                $rewardObj->name = 'decoration';
                $rewardObj->id = $decorId;
                $rewardObj->message = 'Decoration: ' . $decorObj->name;
                $rewardObj->isClaimed = 0;
                break;
            case 'pellet':
                $service = new Equipment_Model();
                $pellet = $service->getEquipment(3);
                $rewardObj->name = 'pellet';
                $rewardObj->id = $pellet->id;
                $rewardObj->message = $pellet->name;
                $rewardObj->isClaimed = 0;
                break;
            case 'incubator':
                $service = new Incubator_Service();
                $incubator = $service->getIncubator(2);

                $rewardObj->name = 'incubator';
                $rewardObj->id = $incubator->id;
                $rewardObj->message = $incubator->name;
                $rewardObj->isClaimed = 0;
                break;
            case 'detector':
                $equipmentdata = array(5, 6, 7);
                $eqId = $equipmentdata[array_rand($equipmentdata, 1)];
                $service = new Equipment_Model();
                $detector = $service->getEquipment($eqId);
                $rewardObj->name = 'detector';
                $rewardObj->id = $detector->id;
                $rewardObj->message = $detector->name;
                $rewardObj->isClaimed = 0;
                break;
            case 'diamond':
                $rewardObj->name = 'diamond';
                $rewardObj->id = $detector->id;
                $rewardObj->message = '10 diamonds';
                $rewardObj->isClaimed = 0;
                break;
        }

        return $rewardObj;
    }

    public function exec_decoration() {
        $decorationData = range(1, 20);
        $id = array_rand($decorationData, 1);

        $decorId = $decorationData[$id];

        $decorService = new Decoration_Model();
        $decorObj = $decorService->getDecor($decorId);

        //-- eksekusi ke inventory player
        $inslotService = new InventorySlot($this->playerId);
        $inslotService->addItemDecor($decorId);

        $result = array(
            'name' => 'decoration',
            'id' => $decorId,
            'message' => 'You get ' . $decorObj->name,
            'img' => $decorObj->imageUrl[0]
        );

        return $result;
    }

    public function exec_incubator() {
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(2);

        $incubator->playerHave = intval($incubator->playerHave) + 1;

        $service->save($incubator);

        $result = array(
            'name' => 'incubator',
            'id' => $incubator->id,
            'message' => 'You get ' . $incubator->name,
            'img' => $incubator->imageSource
        );

        return $result;
    }

    public function exec_detector() {
        $equipmentdata = array(5, 6, 7);
        $eqId = $equipmentdata[array_rand($equipmentdata, 1)];

        $service = new Equipment_Model();
        $detector = $service->getEquipment($eqId);

        $invSlotService = new InventorySlot($this->playerId);
        $invSlotService->addItemEquipment($detector->id);
        $result = array(
            'name' => 'detector',
            'id' => $detector->id,
            'message' => 'You get ' . $detector->name,
            'img' => ''
        );

        return $result;
    }

    public function exec_pellet() {
        $service = new Equipment_Model();
        $pellet = $service->getEquipment(3);

        $invSlotService = new InventorySlot($this->playerId);
        $invSlotService->addItemEquipment($pellet->id);
        $result = array(
            'name' => 'pellet',
            'id' => 0,
            'message' => 'You get ' . $pellet->name,
            'img' => ''
        );

        return $result;
    }

    public function exec_diamond() {
        $player = XMI::load('player', $this->playerId);

        $player->diamonds = intval($player->diamonds) + 10;

        XMI::store($player);

        $result = array(
            'name' => 'diamond',
            'id' => 0,
            'message' => 'You get 10 diamonds',
            'img' => ''
        );
        return $result;
    }

}

/**
 * Minigame service
 */
class Minigame_Service {

    var $regionId = 0;
    var $playerId = 0;
    var $filePath = '';
    var $playerObj = stdClass;
    var $minigameData = stdClass;

    /**
     * @var integer  2 * 3600; 2 jam
     */
    //var $energyTime = 600;
    var $energyTime = 7200;

    function __construct($regionId, $playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }

        $this->playerObj = XMI::load('player', $this->playerId);

        $this->regionId = $regionId;
        $directoryPath = Player_Model::getDirectory($playerId);
        $this->filePath = $directoryPath . "/minigame.data";

        if (!is_file($this->filePath)) {
            $this->setupMinigame();
        }

        $this->minigameData = $this->getData();
    }

    private function getData() {
        $file = file_get_contents($this->filePath);
        $output = json_decode($file);
        $result = new stdClass();

        //-- lakukan normalisasi data
        foreach ($output as $key => $value) {
            if ($value->id == $this->regionId) {
                $tempEnergy = intval($value->totalEnergy);
                if ($tempEnergy < 5) {
                    //-- hitung ulang berapa energy
                    $now = time();
                    $start = strtotime($value->startCountdown);
                    $energytime = $this->energyTime;
                    $newStartCountdown = $value->startCountdown;

                    //-- cari berapa banyak energy yg udah bertambah
                    $newEnergy = floor(($now - $start) / $energytime);

                    //-- tambahkan ke energy sebelumnya
                    $totalEnergy = $newEnergy + intval($value->totalEnergy);
                    if ($totalEnergy >= 5) {
                        $totalEnergy = 5;
                    } else {
                        //-- kalkulasikan berapa countdown nya setelah penambahan energy
                        $newCountdown = $start + ($newEnergy * $energytime);
                        $newStartCountdown = date(clientDateFormat, $newCountdown);
                    }

                    //-- binding new energy ke object nya
                    $value->totalEnergy = $totalEnergy;
                    $value->startCountdown = $newStartCountdown;
                }

                $result = $value;
            }
        }

        file_put_contents($this->filePath, json_encode(array_values($output)));

        return $result;
    }

    private function setupMinigame() {
        $output = array();

        $createMasterData = function($id) {
            $obj = new stdClass();

            /**
             * id as integer
             * ngikutin id dari tiap region di island
             * 1 = atea, 2 = oidur, 3 = frusth, 4 = routh
             */
            $obj->id = $id;
            $obj->totalEnergy = 5;
            //$obj->serverTime = strtotime(date(clientDateFormat));
            $obj->startCountdown = date(clientDateFormat);
            //$obj->isAvailable = 0;
            $obj->lastUsed = date(clientDateFormat);
            $obj->bestWave = 0;
            $obj->bestTime = 0;
            $obj->sess = $this->generateSession();

            return $obj;
        };

        for ($i = 0; $i <= 4; $i++) {
            $output[] = $createMasterData($i);
        }

        file_put_contents($this->filePath, json_encode(array_values($output)));
    }

    function generateSession() {
        //return substr(sha1(time()), 0, 4);
        //return md5(time());

        $sessid = date('YmdHis');

        if (is_file($this->filePath)) {
            $obj = new Minigame_Record($sessid, $this->regionId);
        }

        return $sessid;
    }

    function save() {
        $file = file_get_contents($this->filePath);
        $output = json_decode($file);
        $result = array();
        foreach ($output as $key => $value) {
            if ($value->id == $this->minigameData->id) {
                $value = $this->minigameData;
            }
            $result[$key] = $value;
        }
        file_put_contents($this->filePath, json_encode(array_values($result)));
    }

    function getSetings() {
        $filePath = BASEPATH . '/modules/minigame.json';
        if (intval($this->playerObj->tester) === 1) {
            $filePath = BASEPATH . '/modules/minigame_developer.json';
        }

        $file = file_get_contents($filePath);
        $output = json_decode($file);

        return $output;
    }

}
