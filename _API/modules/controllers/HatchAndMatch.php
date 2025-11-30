<?php

##### -- setiap ganti char ubah hnm_Service->periode dan hnm_Score->fetchMasterData
/**
 * Description of HatchAndMatch
 * @author ali
 */

class hnm_Controller {

    public static function fetchData() {
        //$app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        // $regionId = 0;

        $hnmService = new hnm_Service($playerId);
        $score = new hnm_Score($playerId);

        $output = array(
            'MinigameData' => $hnmService->data,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'ScoreAsset' => $score->getChars(),
            'ScoreData' => $score->getScores()
        );
        echo json_encode($output);
    }

    /**
     * sess digunakan agar mencegah claim reward menang bisa lebih dari sekali
     */
    public static function useEnergy() {
        $app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        //$regionId = 0;

        $player = XMI::load('player', $playerId);
        $hnmService = new hnm_Service($playerId);

        $totalEnergy = intval($hnmService->data->totalEnergy);
        if ($totalEnergy < 1) {
            return false;
        }

        $tempEnergy = $totalEnergy - 1;
        if ($tempEnergy == 4) {
            $hnmService->data->startCountdown = date(clientDateFormat);
        }

        $hnmService->data->sess = $hnmService->generateSession();
        $hnmService->data->lastUsed = date(clientDateFormat);
        $hnmService->data->totalEnergy = $tempEnergy;

        //-- prevent rooted device playing game
        if (intval($player->is_rooted) === 1) {
            //return false;
        }

        $record = new hnm_Record($hnmService->data->sess, $playerId);

        XMI::begin();
        try {
            $player->hnm_log = date(serverDateFormat);

            //-- save player data
            XMI::store($player);

            //-- simpan minigame data
            $hnmService->save();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'MinigameData' => $hnmService->data,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'Record' => $record->data,
            'test' => $hnmService->filePath
        );
        echo json_encode($output);
    }

    public static function refillEnergy() {
        $app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        // $regionId = 0;

        $player = XMI::load('player', $playerId);

        $hnmService = new hnm_Service($playerId);
        $price = 5;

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
        $blnc->description = 'hnm refill energy';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kurangi diamond player
        $player->diamonds = intval($player->diamonds) - $price;

        //-- tambahkan energi player jadi 5
        $hnmService->data->lastUsed = date(clientDateFormat);
        $hnmService->data->totalEnergy = 5;
        $hnmService->data->startCountdown = date(clientDateFormat);

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan minigame data
            $hnmService->save();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'MinigameData' => $hnmService->data,
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    public static function fetchHelper() {

        $playerId = XMI::identifyRequest();

        $helperServ = new hnm_Helper($playerId);


        $output = array(
            'masterdata' => $helperServ->masterdata,
            'saldo' => $helperServ->data
        );
        echo json_encode($output);
    }

    public static function buyHelper() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $helperId = intval($request->params('helperId'));

        $helperServ = new hnm_Helper($playerId);
        $item = $helperServ->getData($helperId);
        $saldoItem = $helperServ->getSaldoItem($helperId);
        $playerObj = XMI::load('player', $playerId);

        //-- validasi saldo player
        if (intval($playerObj->diamonds) < intval($item->price)) {
            return false;
        }

        //-- ## Inject Balance
        $player = $playerObj;
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($item->price);
        $blnc->description = 'hnm purchase helper id-' . $helperId;
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $item->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //


        XMI::begin();
        try {
            //-- tambahkan saldo helper player
            $saldoItem->saldo = intval($saldoItem->saldo) + 1;
            $helperServ->storeSaldo($saldoItem);

            //-- kurangi diamond player
            $playerObj->diamonds = intval($playerObj->diamonds) - intval($item->price);

            //-- save player data
            XMI::store($playerObj);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'masterdata' => $helperServ->masterdata,
            'saldo' => $helperServ->data,
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    public static function useHelper() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        //$regionId = 0;
        $helperId = intval($request->params('helperId'));

        $helperServ = new hnm_Helper($playerId);
        $saldoItem = $helperServ->getSaldoItem($helperId);
        $saldoItem->saldo = intval($saldoItem->saldo) - 1;

        if ($saldoItem->saldo < 0) {
            return false;
        }
        $helperServ->storeSaldo($saldoItem);

        if ($helperId === 1) {
            //-- update record
            $hnmService = new hnm_Service($playerId);
            $record = new hnm_Record($hnmService->data->sess, $regionId, $playerId);
            $record->data->ids = 1;
            $record->saveRecord();
        }


        $output = array(
            'saldo' => $helperServ->data
        );
        echo json_encode($output);
    }

    public static function exchange() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $cid = intval($request->params('cid'));
        $regionId = rand(1, 4);

        $scoreServ = new hnm_Score($playerId);
        $masterscore = $scoreServ->getMasterScore($cid);
        $playerscore = $scoreServ->getPlayerScore($cid);

        $newchar = $scoreServ->createExchangeChar($regionId, $cid);

        //-- validasi minumum exchange
        if (intval($masterscore->exch) > intval($playerscore->total)) {
            return false;
        }

        if (!$newchar) {
            return false;
        }

        XMI::begin();
        try {
            XMI::store($newchar);

            //-- insert new char player
            $charServ = new Character_Service($playerId);
            $a = $newchar->export();
            $b = (object) $a;
            $charServ->save($b);

            //-- reset player char 
            $scoreServ->createNewScore();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'message' => "You get a new monster.",
            'ScoreData' => $scoreServ->getScores(),
            'newchar' => $newchar
        );
        echo json_encode($output);
    }

    public static function moving() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        //$regionId = 0;
        $notasi = json_decode($request->params('notasi'));

        $hnmService = new hnm_Service($playerId);
        $record = new hnm_Record($hnmService->data->sess, $playerId);
        $record->data->rubik = $notasi->cube[4];
        $record->data->ml = intval($record->data->ml) - 1;
        $record->saveRecord();
        $record->addHistory('move', json_encode($notasi));

        $output = array(
            'Record' => $record->data
        );
        echo json_encode($output);
    }

    public static function matching() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $cid = intval($request->params('cid'));
        $matchIdxs = (array) $request->params('idxs');
        //$regionId = 0;
        $patternBonus = intval($request->params('pbns'));
        $doubleScoreBonus = 0;

        $hnmService = new hnm_Service($playerId);
        $record = new hnm_Record($hnmService->data->sess, $playerId);

        //-- todo: harus di validasi matching nya $matchIdxs dengan $record->rubik
        //
        //
        //-- validasi apakah moveLeft belum tidak error
        if (intval($record->ml) < 0) {
            return false;
        }

        if (intval($record->data->ids) === 1) {
            $doubleScoreBonus = count($matchIdxs);
        }

        $tscore = count($matchIdxs) + $doubleScoreBonus + $patternBonus;
        $scoreServ = new hnm_Score($playerId);
        $cscore = $scoreServ->getPlayerScore($cid);
        $cscore->total = intval($cscore->total) + $tscore;
        $scoreServ->saveScore($cscore);

        $record->data->mc = intval($record->data->mc) + 1;
        $record->data->mt = intval($record->data->mt) + $tscore;
        $record->saveRecord();
        $record->addHistory('match', json_encode($matchIdxs));

        //-- cek apakah dapat bonus 1000 coin
        if (count($matchIdxs) === 64) {
            $player = XMI::load('player', $playerId);

            //-- ## Inject Balance
            $prize = 1000;
            $blnc = XMI::dispense('balance');
            $blnc->transon = date(serverDateFormat);
            $blnc->player_id = $player->id;
            $blnc->username = $player->username;
            $blnc->coin_before = $player->coins;
            $blnc->coin_after = $player->coins + $prize;
            $blnc->diamond_before = $player->diamonds;
            $blnc->diamond_after = $player->diamonds;
            $blnc->description = 'hnm get coin';
            $blnc->ctype = 'coin';
            $blnc->cvalue = $prize;
            $blnc->cflow = 'plus';
            XMI::store($blnc);
            //-- ##
            //
        
            $player->coins = intval($player->coins) + 1000;
            XMI::store($player);


            //-- event ramadhan, dapet nictis
            $now = time();
            $limit = strtotime('2017-06-30 23:59:00');
            if ($now < $limit) {
                $scoreServ = new hnm_Score($playerId);
                $newchar = $scoreServ->createExchangeChar(1, 20);

                XMI::store($newchar);

                //-- insert new char player
                $charServ = new Character_Service($playerId);
                $a = $newchar->export();
                $b = (object) $a;
                $charServ->save($b);
            }
        }

        $output = array(
            'Record' => $record->data,
            'ScoreData' => $scoreServ->getScores(),
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    public static function buyMove() {
        $app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        $helperId = 7;
        //$regionId = 0;

        $helperServ = new hnm_Helper($playerId);
        $item = $helperServ->getData($helperId);
        $playerObj = XMI::load('player', $playerId);

        //-- validasi saldo player
        if (intval($playerObj->diamonds) < intval($item->price)) {
            return false;
        }

        //-- ## Inject Balance
        $player = $playerObj;
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($item->price);
        $blnc->description = 'hnm purchase move';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $item->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- catat sudah berapa kali belanja move buy move count
        $hnmService = new hnm_Service($playerId);
        $record = new hnm_Record($hnmService->data->sess, $playerId);
        $record->data->bmc = intval($record->data->bmc) + 1;
        $record->data->ml = intval($record->data->ml) + 10;
        $record->saveRecord();

        XMI::begin();
        try {

            //-- kurangi diamond player
            $playerObj->diamonds = intval($playerObj->diamonds) - intval($item->price);

            //-- save player data
            XMI::store($playerObj);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'Record' => $record->data,
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

    static function goldenBonus() {
        //$app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        //$regionId = 0;

        $hnmService = new hnm_Service($playerId);

        $record = new hnm_Record($hnmService->data->sess, $playerId);

        //-- validasi dulu
        if (intval($record->data->iug) === 1 || intval($record->data->ihg) === 0) {
            return false;
        }

        $record->data->ml = intval($record->data->ml) + 5;
        $record->data->iug = 1;
        $record->saveRecord();
        $record->addHistory('goldenbonus', 'add 5 moves.');

        $output = array(
            'Record' => $record->data
        );
        echo json_encode($output);
    }

}

/**
 * Hatch n Match Service
 */
class hnm_Service {

    var $playerId = 0;
    var $filePath = '';
    var $data;
    var $energyTime = 7200;
    var $periode = 17;

    function __construct($playerId = null) {
        if ($playerId === null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }

        $this->initializeData();
    }

    private function initializeData() {
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $this->filePath = $directoryPath . '/hatchnmatch.data';

        if (!is_file($this->filePath)) {
            $this->createNewData();
        }

        $this->getData();
        $this->checkPeriode();
    }

    function checkPeriode() {
        $value = json_decode(file_get_contents($this->filePath), true);

        if (intval($value['periode']) != $this->periode) {
            $scoreService = new hnm_Score($this->playerId);
            $scoreService->createNewScore();
            
            
            $value['periode'] = $this->periode;
            file_put_contents($this->filePath, json_encode($value));
            $this->data = (object) $value;
        }
    }

    function getData() {
        $value = json_decode(file_get_contents($this->filePath));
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
        file_put_contents($this->filePath, json_encode($value));
        $this->data = $value;
        return $value;
    }

    function save() {
        $value = $this->data;
        return file_put_contents($this->filePath, json_encode($value));
    }

    private function createNewData() {
        $obj = new stdClass();
        $obj->totalEnergy = 5;
        $obj->startCountdown = date(clientDateFormat);
        $obj->lastUsed = date(clientDateFormat);
        $obj->sess = $this->generateSession();
        $obj->periode = $this->periode;


        file_put_contents($this->filePath, json_encode($obj));

        $this->data = $obj;
        return $obj;
    }

    function generateSession() {
        //return substr(sha1(time()), 0, 4);
        //return md5(time());

        $sessid = date('YmdHis');



        return $sessid;
    }

}

/**
 * Hatch n Match Score
 */
class hnm_Score {

    var $playerId = 0;
    var $filePath = '';
    //var $minigameData = stdClass;
    //var $commons = array(3, 5, 7, 10, 12);
    //var $special = 18;
    var $commons = array();
    var $special = 0;
    var $data = array();
    var $masterdata;
    var $versionNumber;

    /**
     * Create Score Object
     * @param integer $playerId
     */
    function __construct($playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $this->filePath = $directoryPath . '/hnm-score.data';

        $row = XMI::getRow("select ver from player where id =?", array($this->playerId));
        $this->versionNumber = intval(str_replace('.', '', $row['ver']));

        $this->fetchMasterData();
        $this->initialize();
    }

    private function fetchMasterData() {
        // var $commons = array(3, 5, 7, 10, 12);
        $output = array();

        //-- thorod
        $output[0] = new stdClass();
        $output[0]->cid = 3;
        $output[0]->exch = 800;
        $output[0]->sc = 0;

        //-- (update-eos) eos=5 - plua=4
        $output[1] = new stdClass();
        $output[1]->cid = 5;
        $output[1]->exch = 800;
        $output[1]->sc = 0;

        $output[2] = new stdClass();
        $output[2]->cid = 7;
        $output[2]->exch = 800;
        $output[2]->sc = 0;

        $output[3] = new stdClass();
        $output[3]->cid = 10;
        $output[3]->exch = 800;
        $output[3]->sc = 0;

        $output[4] = new stdClass();
        $output[4]->cid = 12;
        $output[4]->exch = 800;
        $output[4]->sc = 0;

        $output[5] = new stdClass();
        $output[5]->cid = 14;
        $output[5]->exch = 800;
        $output[5]->sc = 1;

        $commons = array();
        foreach ($output as $value) {
            if ($value->sc === 1) {
                $this->special = $value->cid;
            } else {
                $commons[] = $value->cid;
            }
        }
        $this->commons = $commons;
        $this->masterdata = $output;

        return $output;
    }

    private function initialize() {
        if (!is_file($this->filePath)) {
            $this->createNewScore();
        }

        $file = file_get_contents($this->filePath);
        $this->data = json_decode($file);

        //-- penyesuaian jika special char berbeda
        foreach ($this->data as $value) {
            if (intval($value->sc) === 1 && intval($value->cid) !== $this->special) {
                $this->updateSpecialScore();
                break;
            }

            //-- (update-eos) penyesuaian perubahan eos menjadi plua
            /*
              if (intval($value->cid) === 5 && intval($value->sc) === 0) {
              $this->updateEosToPlua();
              }
             */
        }

        //-- penyesuaian bug karna pergantian plua dan eos -- normalisasi data
        
    }

    //-- dipake sama hnm_Service->checkPeriode
    function resetScore() {
        $data = array();
        foreach ($this->data as $key => $value) {
            $value->total = 0;
            $data[$key] = $value;
        }
        file_put_contents($this->filePath, json_encode(array_values($data)));
        $this->data = $data;
    }

    private function updateSpecialScore() {
        $data = array();
        foreach ($this->data as $key => $value) {
            if (intval($value->sc) === 1) {
                $value->cid = $this->special;
                $value->total = 0;
            }

            $data[$key] = $value;
        }
        file_put_contents($this->filePath, json_encode(array_values($data)));
        $this->data = $data;
    }

    private function updateEosToPlua() {
        $data = array();
        foreach ($this->data as $key => $value) {
            if (intval($value->cid) === 5 && intval($value->sc) === 0) {
                $value->cid = 4;
            }
            $data[$key] = $value;
        }
        file_put_contents($this->filePath, json_encode(array_values($data)));
        $this->data = $data;
    }

    /**
     * Untuk meng create / reset data score player yang baru
     * @return array data score player
     */
    function createNewScore() {
        $data = array();
        $idx = 0;

        //-- char common
        foreach ($this->commons as $value) {
            $score = new stdClass();
            $score->cid = $value;
            $score->total = 0;
            $score->sc = 0;
            $data[$idx] = $score;

            $idx++;
        }

        //-- char special
        $score = new stdClass();
        $score->cid = $this->special;
        $score->total = 0;
        $score->sc = 1;
        $data[5] = $score;


        file_put_contents($this->filePath, json_encode(array_values($data)));
        $this->data = $data;

        return $data;
    }

    function getChars() {

        $output = array();
        $output['common'] = $this->commons;
        $output['special'] = $this->special;

        return $output;
    }

    function getScores() {
        $result = array();
        foreach ($this->data as $value) {
            $master = $this->getMasterScore($value->cid);
            $value->exch = $master->exch;
            $result[] = $value;
        }
        return $result;
    }

    function saveScore($cscore) {
        $scoredata = array();
        foreach ($this->data as $value) {
            if (intval($value->cid) === intval($cscore->cid)) {
                $value = $cscore;
            }
            $scoredata[] = $value;
        }
        file_put_contents($this->filePath, json_encode(array_values($scoredata)));
        $this->data = $scoredata;
    }

    /**
     * Untuk mengambil masterdata score char
     * @param type $charId
     * @return object scorechar
     */
    function getMasterScore($charId) {
        $result = new stdClass();
        foreach ($this->masterdata as $value) {
            if (intval($value->cid) === intval($charId)) {
                $result = $value;
                break;
            }
        }
        return $result;
    }

    /**
     * Untuk mengambil player score char
     * @param type $charId
     * @return object scorechar
     */
    function getPlayerScore($charId) {
        $result = new stdClass();
        foreach ($this->data as $value) {
            if (intval($value->cid) === intval($charId)) {
                $result = $value;
                break;
            }
        }
        return $result;
    }

    /**
     * Untuk meng create char baru hasil exchange
     * @param int $regionId
     * @param int $cid
     * @return object ORM eggcode or false if not;
     */
    function createExchangeChar($regionId, $cid) {
        //-- (update-eos)
        if ($this->versionNumber < 320 && $cid == 5) {
            // return false;
        }

        $player = XMI::load('player', $this->playerId);
        $charServ = new Character_Service($this->playerId);
        //$charsInStage = $charServ->getCharsInStage($regionId);
        //-- choose default island
        $charsInThisStage = array();
        $charService = $charServ;
        $limitCharsEachStage = 10;
        for ($environtmentId = $player->current_region; $environtmentId > 0; $environtmentId--) {
            $charsInThisStage = $charService->getCharsInStage($environtmentId);
            if (count($charsInThisStage) < $limitCharsEachStage) {
                $regionId = $environtmentId;
                break;
            }
        }

        $hatchedChar = $charServ->getChar($cid);
        $newEggCode = XMI::dispense('eggcode');
        $statsChar = (array) $hatchedChar->stats;
        $lifespanday = $statsChar['lifespanday'];

        $newEggCode->code = XMI::generateEggCode();
        $newEggCode->parent = 'exchange';
        $newEggCode->stage = $regionId;
        $newEggCode->nickname = $hatchedChar->name;
        $newEggCode->char_id = $hatchedChar->id;
        $newEggCode->dead_on = date(serverDateFormat, strtotime("+ $lifespanday days"));
        $newEggCode->hatched_on = date(serverDateFormat);
        $newEggCode->hatched_by = 0;
        $newEggCode->player_id = $this->playerId;
        $newEggCode->is_still_alive = 1;
        $newEggCode->eggclass = 'silver';
        $newEggCode->stage = $regionId;
        $newEggCode->nickname = $hatchedChar->name . (count($charServ->playerChars) + 1);

        return $newEggCode;
    }

}

class hnm_Record {

    var $playerId = 0;
    var $directoryPath = '';
    var $filePath = '';
    var $historyPath = '';
    var $rubikfile = '';

    /**
     * @var stdclas record hnm player
     */
    var $data;
    var $sessid = '';

    //var $regionId = 0;

    /**
     * Create new hnm record
     * @param type $sessid
     * @param type $regionId
     * @param type $playerId
     */
    function __construct($sessid, $playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }

        // $this->regionId = intval($regionId);
        $this->sessid = $sessid;

        $this->initializeData();
    }

    /**
     * Untuk mengecek apakah di region tsb si player punya golden char gak
     * @return boolean isHaveGolden Helper
     */
    private function isHaveGoldenHelper() {
        //-- cek golden helper
        $charService = new Character_Service($this->playerId);
        $playerChars = $charService->getAllPlayerCharacters();
        $haveGolden = false;
        if (count($playerChars) > 0) {
            foreach ($playerChars as $value) {
                if ($value->eggclass == 'golden') {
                    $haveGolden = true;
                    break;
                }
            }
        }
        return $haveGolden;
    }

    private function initializeData() {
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
        $todayDir = $directoryPath . '/' . $getDate($this->sessid);
        if (!is_dir($todayDir)) {
            mkdir($todayDir);
        }

        //-- cek folder player ada gak
        $playerDir = $todayDir . '/' . $this->playerId;
        if (!is_dir($playerDir)) {
            mkdir($playerDir);
        }

        $filename = 'hnm_' . $this->sessid . '.data';
        $historyfile = 'hnm_log_' . $this->sessid . '.data';

        $this->directoryPath = $playerDir;
        $this->filePath = $this->directoryPath . '/' . $filename;
        $this->historyPath = $this->directoryPath . '/' . $historyfile;

        if (!is_file($this->filePath)) {
            $this->createNewRecord();
        }

        $this->data = json_decode(file_get_contents($this->filePath));
    }

    function createNewRecord() {
        $obj = new stdClass();

        /**
         * session id
         */
        $obj->sid = $this->sessid;

        /**
         * move left
         */
        $obj->ml = 30;

        /**
         * Buy move counter
         */
        $obj->bmc = 0;

        /**
         * is have golden
         */
        $obj->ihg = intval($this->isHaveGoldenHelper());

        /**
         * is used golden / 0 atau 1
         */
        $obj->iug = 0;

        /**
         * Sudah pake double score
         */
        $obj->ids = 0;

        /**
         * is eliminate char
         */
        $obj->iech = 0;

        /**
         * Match counter, sudah berapa kali matching block
         */
        $obj->mc = 0;

        /**
         * Total match secara keseluruhan
         */
        $obj->mt = 0;

        /**
         * Kondisi rubik terakhir
         */
        $obj->rubik = array();

        return file_put_contents($this->filePath, json_encode($obj));
    }

    function saveRecord() {
        //file_put_contents($this->filePath, json_encode($this->data, JSON_PRETTY_PRINT));
        file_put_contents($this->filePath, json_encode($this->data));
    }

    /**
     * 
     * @param string $mode
     * @param string $value
     */
    function addHistory($mode, $value) {
        $filepath = $this->historyPath;
        $text = date(serverDateFormat) . " | " . $mode . " | " . $value;

        file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);
    }

}

/**
 * Hatch n Match Helper
 */
class hnm_Helper {

    var $playerId = 0;
    var $filePath = '';
    var $masterdata;
    var $data;

    function __construct($playerId = null) {
        if ($playerId == null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }

        $this->initHelperPlayer();
    }

    private function initHelperPlayer() {
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $this->filePath = $directoryPath . "/hnm-helper.data";

        if (!is_file($this->filePath)) {
            $this->setupNewHelper();
        }

        $this->fetchMasterdata();
        $this->fetchSaldo();
    }

    private function fetchMasterdata() {
        $path = BASEPATH . '/masterdata/hnm-products.json';
        $file = file_get_contents($path);
        $output = json_decode($file);

        $this->masterdata = $output;
        return $output;
    }

    private function fetchSaldo() {
        $file = file_get_contents($this->filePath);
        $output = json_decode($file);

        $this->data = $output;
        return $output;
    }

    private function setupNewHelper() {
        $playerHelpers = array();
        $masterdata = $this->fetchMasterdata();

        foreach ($masterdata as $data) {
            $helper = new stdClass();
            $helper->id = $data->id;
            $helper->saldo = 1;

            /**
             * sudah berapa kali belanja
             */
            $helper->history = 0;

            /**
             * terakhir pakai
             */
            $helper->last = '';

            $playerHelpers[] = $helper;
        }

        file_put_contents($this->filePath, json_encode(array_values($playerHelpers)));

        $this->data = $playerHelpers;

        return $this->data;
    }

    /**
     * untuk  mengambil data master helper berdasarkan id
     * @param integer $id
     */
    function getData($id) {
        $result = new stdClass();

        foreach ($this->masterdata as $data) {
            if ($data->id === $id) {
                return $data;
            }
        }

        return $result;
    }

    /**
     * Untuk mengambil object saldo item
     * @param type $id
     * @return \stdClass of saldo item
     */
    function getSaldoItem($id) {
        $result = new stdClass();

        foreach ($this->data as $data) {
            if ($data->id === $id) {
                return $data;
            }
        }

        return $result;
    }

    function storeSaldo($objSaldo) {
        $datasaldo = $this->data;
        $output = array();
        foreach ($datasaldo as $key => $value) {
            if (intval($value->id) === intval($objSaldo->id)) {
                $value = (object) $objSaldo;
            }
            $output[$key] = $value;
        }

        file_put_contents($this->filePath, json_encode(array_values($output)));

        $this->data = $output;
    }

}
