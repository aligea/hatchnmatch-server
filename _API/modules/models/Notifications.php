<?php

class Notification {

    var $playerId = 0;

    function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }
    }

    private function getActionNotif() {
        $notifdata = array();
        $startId = 10;
        /*
          $notif = new stdClass();
          $notif->text = "Logging Wood is done.";
          $notif->notifTime = date(clientDateFormat, strtotime("+ 1 hours"));
         */
        //-- ambil data player
        $player = XMI::load('player', $this->playerId);
        for ($j = 1; $j <= intval($player->current_region); $j++) {
            $isleService = new Island_Region($j, $this->playerId);
            $regionData = $isleService->fetchRegionData();

            $i = 0;
            foreach ($regionData as $key => $value) {
                $value = (object) $value;
                $i++;
                //-- wood, stone, gold
                $targetName = $key;
                if ($value->isWorking == 1) {
                    $text = "";
                    if ($value->farmingStatus == 2) {
                        $actionName = (strtolower($key) == 'wood') ? 'Planting' : 'Exploring';
                        $islandName = $isleService->getMasterData()->name;
                        $text = "$actionName $targetName in $islandName";
                    }
                    if ($value->farmingStatus == 4) {
                        $actionName = (strtolower($key) == 'wood') ? 'Logging' : 'Mining';
                        $islandName = $isleService->getMasterData()->name;
                        $text = "$actionName $targetName in $islandName";
                    }

                    $notif = new stdClass();
                    $notif->id = $startId + $i;
                    $notif->text = "Your characters have completed their tasks ($text). 
					Click now to assign them new jobs and claim your coins!";
                    $notif->notifTime = date(clientDateFormat, strtotime($value->finishWorkingOn));
                    $notifdata[] = $notif;
                }
            }
        }

        return $notifdata;
    }

    private function freeIncubatorNotif() {
        $data = array();
        $freeIncubator = Incubator_Model::fetchFreeIncubator($this->playerId);

        $notif = new stdClass();
        $notif->id = 1;
        $notif->text = "You have received one free incubator. Claim your incubator and play on!";
        $notif->notifTime = date(clientDateFormat, strtotime($freeIncubator->finishOn));

        $data[] = $notif;
        return $data;
    }

    private function twoDaysNotOpen() {
        $data = array();

        $notif = new stdClass();
        $notif->id = 2;
        $notif->text = "Hello, hatcher! We missed you! Come back to us!";
        $notif->notifTime = date(clientDateFormat, strtotime("+ 2 days"));

        $data[] = $notif;
        return $data;
    }

    private function charRemainingTime() {
        $charService = new Character_Service($this->playerId);
        $notifdata = array();
        $allchars = $charService->getAllPlayerCharacters();

        $startId = 40;
        if (count($allchars) > 0) {
            foreach ($allchars as $key => $value) {
                $notif = new stdClass();
                $notif->id = $startId + $value->id;
                $notif->text = $value->nickname . "'s life will expire less than 6 hours later. Click now to prolong their life!";
                $notif->notifTime = date(clientDateFormat, strtotime($value->dead_on . ' - 6 hours'));

                $notifdata[] = $notif;
            }
        }

        return $notifdata;
    }

    private function hatchingSlotNotif() {
        $notifdata = array();
        $hatchingslots = HatchingSlot::fetchHatcingSlotPlayer($this->playerId);
        $hsId = 3;
        foreach ($hatchingslots as $key => $value) {
            if ($value->isHatching == 1) {
                //hatchEnd activeIncubatorId
                $masterInc = new Incubator_Model();
                $incubator = $masterInc->getIncubator($value->activeIncubatorId);

                $notif = new stdClass();
                $notif->id = $hsId + $value->id;
                $notif->text = "Your $incubator->name is ready to be revealed! Click to see what character is in store for you!";
                $notif->notifTime = date(clientDateFormat, strtotime($value->hatchEnd));

                $notifdata[] = $notif;
            }
        }
        return $notifdata;
    }

    function fetchAll() {
        $actionNotif = $this->getActionNotif();
        $freeInc = $this->freeIncubatorNotif();
        $twoDays = $this->twoDaysNotOpen();
        $charRemaning = $this->charRemainingTime();
        $hatchingslot = $this->hatchingSlotNotif();

        $data = array_merge($actionNotif, $freeInc, $twoDays, $charRemaning, $hatchingslot);

        return $data;
    }

}
