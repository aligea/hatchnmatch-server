<?php

/**
 * Untuk manipulasi data master decoration
 */
class Decoration_Model {

    var $masterdata = array();
    var $pathfile = '';

    function __construct() {
        $this->pathfile = BASEPATH . '/masterdata/decoration.json';
        $jsonFile = file_get_contents($this->pathfile);
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
        unset($jsonFile);
    }

    function getDecor($id) {
        $decor = null;
        foreach ($this->masterdata as $key => $value) {
            if ($value->id == $id) {
                $decor = $value;
                break;
            }
        }
        return $decor;
    }

}

/**
 * Segala urusan Decoration di island
 * @param integer playerId; optional
 */
class Decoration_Service {

    var $playerId = 0;
    var $masterdata = array();
    var $pathfile = '';
    var $decorationData = array();
    var $price = 5;
    var $regionId = 0;

    function __construct($regionId, $playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }

        //-- create - load decoration data of player
        $direcoryName = Player_Model::getPlayerDirectoryName($this->playerId);
        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/playerdata/';
        $directoryPath .= $direcoryName;

        if (!is_dir($directoryPath)) {
            mkdir($directoryPath);
        }

        $this->pathfile = $directoryPath . "/decoration-$regionId.data";
        if (!is_file($this->pathfile)) {
            file_put_contents($this->pathfile, '[]');
        }

        $file = file_get_contents($this->pathfile);
        $this->decorationData = json_decode($file);

        $this->regionId = $regionId;
    }

    function fetchDecorationData() {
        $listdata = (array) $this->decorationData;

        return $listdata;
    }

    /**
     * simpan data decor player
     * @param $obj as object decor
     */
    function saveDecorToEnvirontment($obj) {
        $newData = (array) $obj;
        $newData['path'] = (object) $newData['path'];
        $listdata = $this->fetchDecorationData();
        foreach ($listdata as $key => $value) {
            $itemDecoration = (array) $value;
            $itemDecoration['path'] = (object) $itemDecoration['path'];
            if ($itemDecoration['path']->id == $newData['path']->id) {
                unset($listdata[$key]);
            }
        }
        $listdata[] = $newData;
        $this->decorationData = $listdata;
        return file_put_contents($this->pathfile, json_encode(array_values($listdata)));
    }

}
