<?php
/**
 * Hatching slot business
 */
class HatchingSlot {

	function __construct() {

	}

	public static function fetchMasterData() {
		//-- fetch master data of incubator
		$jsonFile = file_get_contents(BASEPATH . '/masterdata/hatchingslot.json');
		$arr = json_decode($jsonFile);

		return $arr;
	}

	public static function createHatchingSlotPlayer() {
		$masterdata = self::fetchMasterData();
		$arrayData = array();

		foreach ($masterdata as $key => $value) {
			$arrayData[] = $value;
		}
		$directoryPath = Player_Model::getDirectory();
		$pathOfFile = $directoryPath . '/hatchingslot.data';
		$output = json_encode(array_values($arrayData));

		file_put_contents($pathOfFile, $output);
	}

	public static function fetchHatcingSlotPlayer($playerId = null) {
		$directoryPath = Player_Model::getDirectory($playerId);
		$fname = $directoryPath . '/hatchingslot.data';
		
		if(!is_file($fname)){
			self::createHatchingSlotPlayer();
		}
		$file = file_get_contents($fname);

		$output = json_decode($file);
		return $output;
	}

}

/**
 * Hatching slot services
 */
class HatchingSlot_Service extends HatchingSlot {
	var $hatchingSlotPlayer = array();

	function __construct() {
		$data = HatchingSlot::fetchHatcingSlotPlayer();
		$this->hatchingSlotPlayer = $data;
		
		MyDebugging::logger($data);
	}

	function getSlot($id) {
		foreach ($this->hatchingSlotPlayer as $key => $value) {
			if ($value->id == $id) {
				return $value;
			}
		}
	}

	function getAvailableSlot() {
		/*
		 var data = new izyObject('HatchingSlot').getAll();
		 for (var index in data) {
		 var obj = data[index];
		 if (obj.isAvailable == 1) {
		 return obj.id;
		 }
		 }
		 return false;
		 */
		
		for ($i = 1; $i <= 6; $i++) {
			$incubator = $this->getSlot($i);
			if($incubator->isAvailable == 1){
				return $incubator;
			}
		}
		
		//-- if no incubator
		return false;

	}

	public function save($hatchingSlotObject) {
		$directoryPath = Player_Model::getDirectory();
		$fpath = $directoryPath . '/hatchingslot.data';

		$listdata = $this->hatchingSlotPlayer;
		foreach ($listdata as $key => $value) {
			if ($value->id == $hatchingSlotObject->id) {
				unset($listdata[$key]);
			}
		}
		$listdata[] = $hatchingSlotObject;

		return file_put_contents($fpath, json_encode(array_values($listdata)));
	}

}
