<?php

/**
 * Untuk manipulasi data master equipment
 */
class Equipment_Model {

    var $masterdata = array();
    var $pathfile = '';

    function __construct() {
        $this->pathfile = BASEPATH . '/masterdata/equipment.json';
        $jsonFile = file_get_contents($this->pathfile);
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
        unset($jsonFile);
    }

    /**
     * to fetch equipment object from master data
     * @param integer equipmentId
     * @return stdclass object
     */
    function getEquipment($id) {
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
