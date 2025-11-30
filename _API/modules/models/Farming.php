<?php
/**
 * Farming
 */
class Farming {
	var $playerId = 0;

	function __construct($playerId = null) {
		if ($playerId) {
			$this->playerId = $playerId;
		} else {
			$this->playerId = XMI::identifyRequest();
		}
	}

	function getActionNotif() {
		$notifdata = array();

		/*
		 $notif = new stdClass();
		 $notif->text = "Logging Wood is done.";
		 $notif->notifTime = date(clientDateFormat, strtotime("+ 1 hours"));
		 */
		//-- ambil data player
		$player = XMI::load('player', $this->playerId);
		for ($i = 1; $i <= $player->current_region; $i++) {
			$isleService = new Island_Region($i, $this->playerId);
			$regionData = $isleService->fetchRegionData();
			foreach ($regionData as $key => $value) {
				$value = (object)$value;
				//-- wood, stone, gold
				$targetName = $key;
				if ($value->isWorking == 1) {
					if ($value->farmingStatus == 2) {
						$actionName = (strtolower($key) == 'wood') ? 'Planting' : 'Exploring';
						$islandName = $isleService->getMasterData()->name;

						$notif = new stdClass();
						$notif->text = "$actionName $targetName in $islandName is done.";
						$notif->notifTime = date(clientDateFormat, strtotime($value->finishWorkingOn));

						$notifdata[] = $notif;
					}

					if ($value->farmingStatus == 4) {
						$actionName = (strtolower($key) == 'wood') ? 'Logging' : 'Mining';
						$islandName = $isleService->getMasterData()->name;

						$notif = new stdClass();
						$notif->text = "$actionName $targetName in $islandName is done.";
						$notif->notifTime = date(clientDateFormat, strtotime($value->finishWorkingOn));

						$notifdata[] = $notif;
					}
				}
			}

		}

		return $notifdata;
	}

}
