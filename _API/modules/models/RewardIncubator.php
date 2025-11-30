<?php

class RewardIncubator {

    //private $hatchedChar;

    function __construct() {
        
    }

    function getAsketil() {
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(1);
        $incubator->playerHave += 1;
        $service->save($incubator);
    }

    function getStarkad() {
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(3);
        $incubator->playerHave += 1;
        $service->save($incubator);
    }
    
    function getOrodocus() {
        $service = new Incubator_Service();
        $incubator = $service->getIncubator(4);
        $incubator->playerHave += 1;
        $service->save($incubator);
    }

}

?>
