<?php

class Player_Model {

    var $directory = '';
    var $player_id = '';
    var $isNewPlayer = true;

    /**
     * @param ft as finished tutorial ?
     */
    var $ft = 0;
    
    var $trs = 0;

    function __construct() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        /**
         * 
         */
        $uuid = $request->params('uuid');
        $connectedAccountId = $request->params('connectedAccountId');
        $platform = strtolower($request->params('platform'));

        if ($connectedAccountId == "" || $connectedAccountId == 'hatchmarket') {
            $connectedAccountId = $uuid;
        }

        //-- check udah ada belum id game centernya
        $checkRow = XMI::getRow("SELECT id FROM player WHERE connected_account_id=? ", array($connectedAccountId));
        if (intval($checkRow['id']) > 0) {
            //-- ini berarti user pemain lama
            $p = XMI::load('player', $checkRow['id']);
        } else {
            $p = XMI::dispense('player');
        }

        //-- pemain lama atau baru, akan nimpa uuid yang baru. jadi jika akun nya berpindah device, masih aman.
        $p->uuid = $uuid;
        $p->device = $request->params('device');

        if (intval($p->id) > 0) {
            //-- it means registered player
            $this->isNewPlayer = false;
            $_SESSION[session_id()]['active_id'] = $p->id;
        } else {
            //-- lets setup new player
            $this->isNewPlayer = true;
			
            $p->platform = $request->params('platform');
            $p->registered = date('Y-m-d H:i:s');
            $p->username = 'user' . time();
            //$p->phoneno = '';
            //$p->device = json_encode($request->params('device'));
            $p->device = $request->params('device');
            $p->connected_account_id = $connectedAccountId;
            //$p->player_id = '';
            $p->diamonds = 5;
            $p->coins = 0;
            $p->current_region = 1;
            $p->max_population = 10;
            $p->envi_point = 0;
        }


        //-- inject khusus untuk ios development
        //if (strtolower($platform) == 'ios') {
            //$p->ft = 1;
        //}

        XMI::begin();
        try {
            $player_id = xmi::store($p);
			
            $this->player_id = $player_id;
            $this->ft = $p->ft;
            $this->trs = $p->trs;

            //-- after insert a row of new player
            $_SESSION[session_id()]['active_id'] = $p->id;

            if ($this->isNewPlayer) {
                $this->initializeDatabase();
            }

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();
    }

    public function getId() {
        //return $this->player_id;
        return $_SESSION[session_id()]['active_id'];
    }

    /**
     * Returns active playerId from the session
     * @return string
     */
    public static function getActivePlayerId() {
       return $_SESSION[session_id()]['active_id'];
        //return XMI::identifyRequest();
    }

    public function getDirectoryPath() {
        //-- for default dir name - not available
        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/playerdata/';

        $directoryPath .= self::getPlayerDirectoryName($this->getId());

        return $directoryPath;
    }

    /**
     * get path directory name without ending
     * @param $playerId, if not set will fetch from session active player id
     * @return string path
     * @example [BASEPATH]/playerdata/[encryptedTextOfPlayerId]
     */
    public static function getDirectory($playerId = null) {
        $player_id = $playerId;

        if ($playerId == null) {
            $player_id = Player_Model::getActivePlayerId();
        }

        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/playerdata/';

        $directoryPath .= self::getPlayerDirectoryName($player_id);

        if (is_dir($directoryPath)) {
            return $directoryPath;
        } else {
            //-- 2016-11-09 create aja direktorinya
            mkdir($directoryPath);
            return false;
        }
    }

    public static function getPlayerDirectoryName($player_id) {
        return md5($player_id . XMI::key());
    }

    private function initializeDatabase() {
        $directoryPath = $this->getDirectoryPath();

        if (!is_dir($directoryPath)) {
            mkdir($directoryPath);
        }

        $service = new Island_Region(1);
        $service->setupRegion();

        Incubator_Model::setupNewIncubatorPlayer();
        HatchingSlot::createHatchingSlotPlayer();
    }

    public static function getPlayerInfo($playerId = null) {
        /*
          $player->playerId = 'GM';
          $player->diamondBalance = 100000;
          $player->coinBalance = 100000;
          $player->currentEnvirontment = 4;
          $player->enviPoint = 0;
          $player->totalChars = 0;
          $player->maxPopulation = 10;
         * */
        
        $pid = $playerId;
        if(!$playerId){
            $pid = XMI::identifyRequest(); 
        }
        
        $oP = XMI::load('player', $pid);
        $player = new stdClass();
        $player->playerId = $oP->username;
        $player->diamondBalance = $oP->diamonds;
        $player->coinBalance = $oP->coins;
        $player->currentEnvirontment = $oP->current_region;
        $player->enviPoint = $oP->envi_point;
        $player->totalChars = $oP->total_chars;
        $player->maxPopulation = $oP->max_population;

        return $player;
    }

}
