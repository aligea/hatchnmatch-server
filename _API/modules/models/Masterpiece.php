<?php

/**
 * Description of Masterpiece
 *
 * @author ali
 */
class Masterpiece {

    //put your code here
    var $playerId = 0;
    var $regionId = 0;
    var $filepath = '';
    var $data = array();
    var $historyfolder = '';

    /**
     * Construction new class
     * @param int $regionId
     * @param int $playerId
     */
    public function __construct($regionId, $playerId) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }
        $this->regionId = intval($regionId);

        //-- create folder masterpiece
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $folderpath = $directoryPath . '/masterpiece';
        if (!is_dir($folderpath)) {
            mkdir($folderpath);
        }

        //-- bikin folder history di dalam masterpiece
        $this->historyfolder = $folderpath . '/history';
        if (!is_dir($this->historyfolder)) {
            mkdir($this->historyfolder);
        }

        //-- create file
        $this->filepath = $folderpath . '/masterpiece-' . $this->regionId . '.json';
        if (!is_file($this->filepath)) {
            $this->data = $this->createConstructor();
        } else {
            $data1 = file_get_contents($this->filepath);
            $data2 = json_decode($data1, true);
            $this->data = (object) $data2;
        }
    }

    public function fetchData() {
        /*
          $data1 = file_get_contents($this->filepath);
          $data2 = json_encode($data1, true);
          $this->data = (object) $data2;
         */

        $value = $this->data;

        //-- cek apakah si char udah selesasi building masterpiece
        $isBuildingMasterpiece = intval($this->data->ibm);
        if ($isBuildingMasterpiece === 1) {
            $finishBuildingMasterpiece = strtotime($this->data->fbm);
            $now = time();
            if ($finishBuildingMasterpiece < $now) {
                $value = $this->updateMasterpiece();
            }
        }

        return $value;
    }

    /**
     * Identifikasi durasi building masterpiece
     * @return string duration
     */
    public function getDurationBuild() {
        $obj = (object) $this->data;
        $lvm = intval($obj->lvm);

        $duration = '2 hours';
        if ($lvm >= 10) {
            $duration = '4 hours';
        }
        if ($lvm >= 20) {
            $duration = '6 hours';
        }

        return $duration;
    }

    public function save() {
        $value = (object) $this->data;
        file_put_contents($this->filepath, json_encode($value));
        $this->data = $value;

        return $value;
    }

    public function addHistory($history) {
        $filename = $this->data->session . ".json";
        $historypath = $this->historyfolder . "/" . $filename;

        if (!is_file($historypath)) {
            file_put_contents($historypath, '[]');
        }

        $data = file_get_contents($historypath);
        $value = json_decode($data, true);
        $value[] = (array) $history;

        file_put_contents($historypath, json_encode(array_values($value)));
    }

    /**
     * Meningkatkan status building master piece
     * @return stdclass masterpiece data
     */
    public function updateMasterpiece() {
        //-- deklarasi parameter umum
        $value = (object) $this->data;
        $lvm = intval($value->lvm) + 1;
        $pcids = (array) $value->pcids;

        //-- check kenaikan level masterpiece
        if ($lvm > 30) {
            $value->lvm = 0;
        } else {
            $value->lvm = $lvm;
        }

        //-- bunuh char yang lagi kerja
        foreach ($pcids as $cid) {
            //-- ubah status still alive di database 
            XMI::exec("UPDATE eggcode 
			SET dead_on=?, is_still_alive=0
			WHERE id=? AND player_id=?", array(
                date(serverDateFormat),
                $cid,
                $this->playerId
            ));

            //-- hapus char di folder player
            $charService = new Character_Service($this->playerId);
            $charService->deleteChar($cid);
        }

        //-- update properti lainnya
        $value->pcids = array();
        $value->ibm = 0;
        $value->sbm = 0;
        $value->fbm = 0;
        $value->bdm = '0 hours';

        file_put_contents($this->filepath, json_encode($value));
        $this->data = $value;

        return $value;
    }

    public function normalizeData() {
        $obj = $this->data;
        $obj->ibm = 0;
        $obj->sbm = 0;
        $obj->fbm = 0;
        $obj->pcids = array();
        $obj->bdm = '0 hours';
        
        file_put_contents($this->filepath, json_encode($obj));
        $this->data = $obj;
        return $obj;
    }

    private function createConstructor() {
        $obj = new stdClass();
        $obj->id = $this->regionId;
        //$obj->phase = 'small'; //-- tahap none, small, medium, large
        $obj->lvm = 0; // level 1-10
        $obj->ibm = 0; // is building masterpiece, boolean
        $obj->sbm = 0; // startBuilding
        $obj->fbm = 0; // finishBuilding
        $obj->pcids = array(); // player char id yang lagi building
        $obj->bdm = '0 hours'; // building duration; small=2hours, medium=4hours, large=6hours
        $obj->session = date('YmdHis');

        file_put_contents($this->filepath, json_encode($obj));
        return $obj;
    }

}

/**
 * Controller masterpiece untuk di pathc router
 */
class Masterpiece_Controller {

    /**
     * Untuk router masterpiece/finishnow
     * @return boolean
     */
    static function finishnowBuilding() {
        //-- deklarasi variabel umum 
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $mserv = new Masterpiece($regionId, $playerId);
        $playerObj = XMI::load('player', $playerId);

        //-- check - kalkulasi berapa sisa berapa diamond
        //-- perhitungan berapa remaining diamond  ; 1 jam = 1 diamond
        $endtime = strtotime($mserv->data->fbm);
        $oneHour = 3600;
        $timeLeft = $endtime - time();
        $remainingDiamond = ceil($timeLeft / $oneHour);
        
        //-- inject validasi jika 
        if(intval($mserv->data->ibm)=== 0){
            return false;
        }
        
        //-- validasi diamond player cukup gak
        if (intval($playerObj->diamonds) < $remainingDiamond) {
            return false;
        }

        //-- inject siapa tau error remaining diamondnya
        if ($remainingDiamond < 0) {
            $mserv->normalizeData();
            return false;
        }

        //-- inject deklarasi history
        $history = new stdClass();
        $history->on = date(serverDateFormat);
        $history->name = 'finishnow';
        $history->level = intval($mserv->data->lvm) + 1;
        $history->diamond = $remainingDiamond;

        XMI::begin();
        try {
            //-- save player data
            $playerObj->diamonds -= $remainingDiamond;
            XMI::store($playerObj);

            //-- update masterpiece
            $mserv->addHistory($history);
            $mserv->updateMasterpiece();

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        //XMI::close();

        $cservice = new Character_Service();
        $output = array(
            'Masterpiece' => $mserv->data,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'PlayerChars' => $cservice->getAllPlayerCharacters()
        );
        echo json_encode($output);
    }

    /**
     * untuk router masterpiece/build
     * @return boolean
     */
    static function buildMasterpiece() {
        //-- deklarasi variabel umum 
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');
        $pcids = (array) $request->params('pcids');

        $mserv = new Masterpiece($regionId, $playerId);
        $obj = (object) $mserv->data;
        
        //-- inject validasi siapa tau bisa 2x
        if(intval($obj->ibm) === 1){
            return false;
        }

        //-- validasi jumlah char yang di butuhkan
        $jumlahchar = 1;
        if ($obj->lvm >= 10) {
            $jumlahchar = 2;
        }
        if ($obj->lvm >= 20) {
            $jumlahchar = 3;
        }
        
        //-- inject validasi biar char gak berlebih
        if ($jumlahchar > count($pcids)) {
            return false;
        }

        //-- ambil durasi kerja
        $duration = $mserv->getDurationBuild();

        //-- update masterpiece data
        $obj->ibm = 1; // is building masterpiece, boolean
        $obj->sbm = date(clientDateFormat); // startBuilding
        $obj->fbm = date(clientDateFormat, strtotime("+" . $duration)); // finishBuilding
        $obj->pcids = (array) $pcids; // player char id yang lagi building
        $obj->bdm = $duration; // building duration; small=2hours, medium=4hours, large=6hours
        //
        
        //-- add log history
        $history = new stdClass();
        $history->on = date(serverDateFormat);
        $history->name = 'building';
        $history->level = intval($obj->lvm) + 1;
        $history->duration = $obj->bdm;
        $history->start = date(serverDateFormat, strtotime($obj->sbm));
        $history->finish = date(serverDateFormat, strtotime($obj->fmb));
        $history->objChars = array();
        
        //-- inject validasi agar gak boleh lebih dari level 30
        if($history->level > 30){
            return false;
        }
        

        $listcharObj = array();
        $listcharArr = array();
        $objChars = array();
        foreach ($pcids as $cid) {
            if (!$cid) {
                continue;
            }
            $charObj = XMI::load('eggcode', $cid);
            $charObj->ibm = 1;
            $charArr = $charObj->export();

            //-- sisip inject untuk di simpan di orm db
            $listcharObj[] = $charObj;

            //-- sisip inject untuk di simapn di folder player
            $listcharArr[] = $charArr;

            //-- validasi apakah umur char sudah cukup untuk membangun masterpiece
            $deadOn = strtotime($charObj->dead_on);
            $builduntil = strtotime($obj->fbm);
            if ($deadOn < $builduntil) {
                $app->halt(500, 'Data Error');
                $app->stop();
                return false;
            }

            //-- sisip untuk inject di history
            $objChars[] = array("id" => $charObj->id, "char_id" => $charObj->char_id);
        }
        $history->objChars = $objChars;
      
        XMI::begin();
        try {
            //-- simpan di db
            foreach ($listcharObj as $charObj) {
                XMI::store($charObj);
            }

            //-- simpan di folder char player
            $charService = new Character_Service($playerId);
            foreach ($listcharArr as $charArr) {
                //-- simpan charcode di folder player
                $object = (object) $charArr;
                $charService->save($object);
            }

            //-- simpan masterpiece data
            $mserv->data = $obj;
            $mserv->save();

            //-- simpan history
            $mserv->addHistory($history);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        //XMI::close();

        $cservice = new Character_Service();
        $output = array(
            'Masterpiece' => $mserv->data,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'PlayerChars' => $cservice->getAllPlayerCharacters()
        );
        echo json_encode($output);
    }

    static function claimReward() {
        //-- deklarasi variabel umum 
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        //-- deklarasi variabel
        $playerId = XMI::identifyRequest();
        $regionId = $request->params('regionId');

        $mserv = new Masterpiece($regionId, $playerId);
        $mpObj = (object) $mserv->data;

        //-- inject validasi error level masterpiece
        $lvm = intval($mpObj->lvm);
        $available = array(10, 20, 30);
        if (!in_array($lvm, $available)) {
            return false;
        }
        
        //-- inject validasi biar gak bisa claim saat transisi phase
        if(intval($mpObj->ibm) === 1){
            return false;
        }

        $message = '';
        $reward = new Masterpiece_Reward($playerId);
        switch ($lvm) {
            case 10:
                $message = $reward->small();
                break;
            case 20:
                $message = $reward->medium();
                break;
            case 30:
                $message = $reward->large();
                break;
        }

        //-- reset masterpiece
        $mpObj->lvm = 0;
        $mpObj->session = date('YmdHis');
        $mserv->data = $mpObj;
        $mserv->save();

        $cservice = new Character_Service();
        $output = array(
            'Masterpiece' => $mserv->data,
            'PlayerInfo' => Player_Model::getPlayerInfo(),
            'PlayerChars' => $cservice->getAllPlayerCharacters(),
            'Message' => $message
        );
        echo json_encode($output);
    }

    /**
     * 
     * @param type $regionId
     * @param type $playerId
     * @return stdclass masterpiece data
     */
    static function fetchMasterpiece($regionId, $playerId) {
        $mserv = new Masterpiece($regionId, $playerId);
        $value = $mserv->fetchData();

        return $value;
    }

}

class Masterpiece_Reward {

    var $playerId = 0;

    /**
     * 
     */
    function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = intval($playerId);
        } else {
            $this->playerId = XMI::identifyRequest();
        }
    }

    /**
     * 1 Random Detector + 1 mini incubator + coin (1-3)
     */
    function small() {
        $message = "You get ";

        //-- random detector
        $equipmentdata = array(5, 6, 7);
        $eqId = $equipmentdata[array_rand($equipmentdata, 1)];

        $eqServ = new Equipment_Model();
        $eqObj = $eqServ->getEquipment($eqId);
        $message .= "1 " . $eqObj->name;

        $invSlotService = new InventorySlot($this->playerId);
        $invSlotService->addItemEquipment($eqId);

        //-- mini incubator
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(1);
        $incubator->playerHave = intval($incubator->playerHave) + 1;
        $service->save($incubator);
        $message .= ", 1 " . $incubator->name;

        //-- dapet coin juga
        $jumlahcoin = rand(1, 3);
        $player = XMI::load('player', $this->playerId);
        $player->coins = intval($player->coins) + $jumlahcoin;
        XMI::store($player);
        $message .= ", $jumlahcoin coin";


        return $message;
    }

    /**
     * 1 Random Detector + 2 mini incubator + 1 normal pellet + 1-4 coin
     */
    function medium() {
        $message = "You get ";

        //-- random detector
        $equipmentdata = array(5, 6, 7);
        $eqId = $equipmentdata[array_rand($equipmentdata, 1)];
        $pelletId = 3;

        $eqServ = new Equipment_Model();
        $eqrObj = $eqServ->getEquipment($eqId);
        $eqPelletObj = $eqServ->getEquipment($pelletId);
        $message .= "1 " . $eqrObj->name;
        $message .= ", 1 " . $eqPelletObj->name;

        $invSlotService = new InventorySlot($this->playerId);

        //-- random detector
        $invSlotService->addItemEquipment($eqId);

        //-- normal pellet
        $invSlotService->addItemEquipment(3);


        //-- mini incubator
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(1);
        $incubator->playerHave = intval($incubator->playerHave) + 2;
        $service->save($incubator);
        $message .= ", 2 " . $incubator->name;

        //-- dapet coin juga
        $jumlahcoin = rand(1, 4);
        $player = XMI::load('player', $this->playerId);
        $player->coins = intval($player->coins) + $jumlahcoin;
        XMI::store($player);
        $message .= ", $jumlahcoin coin";


        return $message;
    }

    /**
     * 1 Random Detector + 4 mini incubator + 1 Special Syringe + 1  Mystical Potion
     */
    function large() {
        $message = "You get ";

        //-- random detector
        $equipmentdata = array(5, 6, 7);
        $eqId = $equipmentdata[array_rand($equipmentdata, 1)];
        $eqSyringeId = 2;
        $eqMysticalId = 1;

        $invSlotService = new InventorySlot($this->playerId);

        //-- random detector
        $invSlotService->addItemEquipment($eqId);

        //-- Special Syringe
        $invSlotService->addItemEquipment($eqSyringeId);

        //-- Mystical Potion
        $invSlotService->addItemEquipment($eqMysticalId);

        $eqServ = new Equipment_Model();
        $eqrObj = $eqServ->getEquipment($eqId);
        $eqMysticalObj = $eqServ->getEquipment($eqMysticalId);
        $eqSyrigeObj = $eqServ->getEquipment($eqSyringeId);

        $message .= "1 " . $eqrObj->name;
        $message .= ", 1 " . $eqMysticalObj->name;
        $message .= ", 1 " . $eqSyrigeObj->name;

        //-- mini incubator
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(1);
        $incubator->playerHave = intval($incubator->playerHave) + 4;
        $service->save($incubator);
        $message .= ", 4 " . $incubator->name;

        //-- dapet coin juga
        $jumlahcoin = rand(1, 4);
        $player = XMI::load('player', $this->playerId);
        $player->coins = intval($player->coins) + $jumlahcoin;
        XMI::store($player);
        $message .= ", $jumlahcoin coin";

        return $message;
    }

}
