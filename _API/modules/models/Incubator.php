<?php

/**
 * Incubator of each player
 */
class Incubator_Model {

    var $masterdata = array();

    function __construct() {
        //-- fetch master data of incubator
        $jsonFile = file_get_contents(BASEPATH . '/masterdata/incubator.json');
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
    }

    function getIncubator($incID) {
        $obj = new stdClass;

        if (count($this->masterdata) <= 0) {
            return $obj;
        }

        foreach ($this->masterdata as $key => $value) {
            if ($value->id == $incID) {
                $obj = $value;
                break;
            }
        }

        return $obj;
    }

    /** IMPORTANT
     * In server side time in second
     * in client side with javascript, time in milisecond
     * * */
    public static function getStartCountdownFreeIncubator() {
        $playerId = Player_Model::getActivePlayerId();
        $oneminute = 1000 * 60;

        $freeIncubator = new stdClass;

        $freeIncubator->transOn = date('Y-m-d H:i:s');
        $freeIncubator->transNo = md5($playerId + $freeIncubator->transOn);
        $freeIncubator->startOn = $freeIncubator->transOn;
        $freeIncubator->finishOn = date(clientDateFormat, strtotime($freeIncubator->transOn . ' + 6 hours'));
        $freeIncubator->isShowCountdown = true;

        return $freeIncubator;
    }

    public static function createFreeIncubator() {
        $directoryPath = Player_Model::getDirectory();

        $fname = $directoryPath . '/freeIncubator.data';
        $file = fopen($fname, "w") or die('failed create data');
        $freeincubator = (array) Incubator_Model::getStartCountdownFreeIncubator();
        $text = json_encode($freeincubator);

        fwrite($file, $text);
        fclose($file);
    }

    public static function createIncubatorBalance() {
        /*
         *  window.izyObject('IncubatorBalance').reset();

          for (var index in this.masterData) {
          var incubator = this.masterData[index];
          incubator.playerHave = 0;
          if (incubator.id == 1) {
          //incubator.playerHave = 2;
          }

          izyObject('IncubatorBalance').store(incubator);
          }
         */
        $oIncubator = new Incubator_Model();
        $incubators = array();
        foreach ($oIncubator->masterdata as $key => $value) {
            $incubator = $value;
            if ($incubator->id == 1) {
                $incubator->playerHave = 3;
            } else {
                $incubator->playerHave = 0;
            }

            $incubators[] = $incubator;
        }

        $directoryPath = Player_Model::getDirectory();

        $fname = $directoryPath . '/incubators.data';
        $file = fopen($fname, "w") or die('failed create data');
        $text = json_encode($incubators);

        fwrite($file, $text);
        fclose($file);
    }

    public static function fetchFreeIncubator($playerId = null) {
        $directoryPath = Player_Model::getDirectory($playerId);
        $fname = $directoryPath . '/freeIncubator.data';

        if (!is_file($fname)) {
            self::createFreeIncubator();
        }
        $file = file_get_contents($fname);

        $freeincubator = json_decode($file);
        return $freeincubator;
    }

    public static function setupNewIncubatorPlayer() {
        self::createFreeIncubator();
        self::createIncubatorBalance();
    }

    /**
     * Get All incubator data of specific player
     *
     * @param integer $playerId, if not set will be based on active player
     * @return array of stdClass Object incubator of player
     * @see XMI::identifyRequest() to get playerId
     */
    public static function fetchAllIncubatorPlayer($playerId = null) {
        $directoryPath = Player_Model::getDirectory($playerId);
        $fname = $directoryPath . '/incubators.data';

        //-- create kan aja file nya jika error

        if (!is_file($fname)) {
            self::setupNewIncubatorPlayer();
        }
        $file = file_get_contents($fname);

        $output = json_decode($file);
        return $output;
    }

}

/**
 * Incubator balance - Manipulating the incubator that player have
 * @param integer player id, if not set will be based on active session player id
 * @subpackage Incubator_Model class
 */
class Incubator_Service extends Incubator_Model {

    /**
     * @var array of stdclass object incubator player
     */
    var $incubatorPlayer = array();

    /**
     * @var integer playerId of the owner this incubator
     */
    private $playerId;

    function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }
        $this->incubatorPlayer = self::fetchAllIncubatorPlayer($this->playerId);
    }

    /**
     * Return array of object incubator of player (incubator balance);
     * @return array of stdclass object
     * -abg
     */
    function getAllIncubatorPlayer() {
        return $this->incubatorPlayer;
    }

    /**
     * returns stdclass object of incubator player
     * return false if not found
     *
     * @see playerdata/[encytedTextPlayerId]/incubators.data for the structure property of object
     * @return object or false if not found
     */
    function getIncubator($id) {
        foreach ($this->incubatorPlayer as $key => $value) {
            if ($value->id == $id) {
                return $value;
            }
        }
        return false;
    }

    /**
     * Store incubator object based on player
     * Update if object is exsist
     * Insert if new object
     * @param object stdclass of specific incubator player
     */
    function save($incubatorObject) {
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $fpath = $directoryPath . '/incubators.data';

        $listdata = $this->incubatorPlayer;
        foreach ($listdata as $key => $value) {
            if ($value->id == $incubatorObject->id) {
                unset($listdata[$key]);
            }
        }
        $listdata[] = $incubatorObject;

        return file_put_contents($fpath, json_encode(array_values($listdata)));
    }

}
