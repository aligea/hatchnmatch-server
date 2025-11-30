<?php

/**
 * All about island Region per player
 *
 * status farming
 * 1. ready-ready to exploring
 * 2. exploring
 * 3. finished exploring - ready - waiting to destroy
 * 4. Destroying
 * 5. finish destroying, waiting to collect reward
 *
 * iwir = is working with diamond
 */
class Island_Region {

    /**
     * @var RegionData ; array object di dalam  salah satu region
     */
    var $regionData = array();

    /**
     * @var posisi file data region player
     */
    var $filePath = '';

    /**
     * @var region id of atea - routh (1 - 4)
     */
    var $regionId = 0;

    /**
     * @var $playerId; active player id
     */
    var $playerId = 0;
    var $masterdata = array();

    /**
     * @param integer region id
     * @param integer playerID; if not set will be based on active player session
     */
    function __construct($rid, $playerId = null) {
        if ($playerId == null) {
            $this->playerId = Player_Model::getActivePlayerId();
        } else {
            $this->playerId = $playerId;
        }
        $regionId = intval($rid);
        $this->regionId = intval($regionId);
        $directoryPath = Player_Model::getDirectory($playerId);
        $this->filePath = $directoryPath . "/region-$regionId.data";

        if (!is_file($this->filePath)) {
            $this->setupRegion();
        }
        $file = file_get_contents($this->filePath);
        $output = json_decode($file);

        $this->regionData = $output;

        //-- inject fetch island master data
        // $islandmaster = new stdClass();
        $fpath = BASEPATH . '/masterdata/island.json';
        $file2 = file_get_contents($fpath);
        $this->masterdata = json_decode($file2);
    }

    /**
     * gunakan jika mau create new region atau pas beli region baru
     *
     */
    function setupRegion() {
        $output = new stdClass();

        $createTargetProperty = function() {
            $obj = new stdClass();
            $obj->farmingStatus = 1;
            $obj->isWorking = 0;
            $obj->startWorkingOn = 0;
            $obj->finishWorkingOn = 0;
            $obj->isFinishWithDiamond = 0;
            $obj->workingPlayerCharId = 0;
            $obj->isExploring = 0;
            $obj->isDestroying = 0;
            $obj->iwir = 0;
            return $obj;
        };

        $output->wood = $createTargetProperty();
        $output->stone = $createTargetProperty();
        $output->gold = $createTargetProperty();

        $this->regionData = $output;
        file_put_contents($this->filePath, json_encode($output));
    }

    /**
     * Untuk mengambil data region terakhir.
     * Berbeda dengan properti $regionData
     * Didalamnya dilakukan proses update status masing target jika sedang working
     *
     * @return object data region
     *
     */
    function fetchRegionData() {
        $data = array();
        $isUpdating = false;
        foreach ($this->regionData as $key => $value) {
            $value = (object) $value;
            $oldFarmingStatus = intval($value->farmingStatus);

            //-- inject normalisasi data jika ada error
            $targetList = array("gold", "stone", "wood");
            if (!in_array($key, $targetList)) {
                $isUpdating = true;
                continue;
            }

            //-- inject validasi jika terjadi kesalahan status, maka balikkan jadi 1 saja
            if ($oldFarmingStatus > 5 || $oldFarmingStatus < 1) {
                //-- kembalikan ke status 1
                $value->farmingStatus = 1;
                $value->isWorking = 0;
                $value->startWorkingOn = 0;
                $value->finishWorkingOn = 0;
                $value->isFinishWithDiamond = 0;
                //$value->workingPlayerCharId = 0;
                $value->workingSpan = '0 hours';

                $isUpdating = true;
            }

            //-- validasi error saat status 1, 3, 5
            if ($oldFarmingStatus == 1 || $oldFarmingStatus == 3 || $oldFarmingStatus == 5) {
                if (intval($value->isWorking) == 1) {
                    $value->isWorking = 0;
                    $isUpdating = true;
                }
            }

            //-- inject validasi increment status farming
            if ($oldFarmingStatus == 2 || $oldFarmingStatus == 4) {
                if (intval($value->isWorking) == 0) {
                    //-- kondisi di status farming tapi workingstatus nya 0 seharusnya isWorking = 1
                    $value->farmingStatus = $oldFarmingStatus - 1;
                    $value->isWorking = 0;
                    $value->startWorkingOn = 0;
                    $value->finishWorkingOn = 0;
                    $value->isFinishWithDiamond = 0;
                    //$value->workingPlayerCharId = 0;
                    $value->workingSpan = '0 hours';

                    $isUpdating = true;
                } else {
                    //-- cek kalo udah selesai working nya ya naikkan status farmingnya
                    if (strtotime($value->finishWorkingOn) < time()) {
                        //-- increase farming status
                        $value->farmingStatus = $oldFarmingStatus + 1;
                        $value->isWorking = 0;
                        $value->startWorkingOn = 0;
                        $value->finishWorkingOn = 0;
                        $value->isFinishWithDiamond = 0;
                        //$value->workingPlayerCharId = 0;
                        $value->workingSpan = '0 hours';

                        $isUpdating = true;
                    }

                    //-- cek jika char working tapi gak ada workingPlayerCharId maka turunkan status farmingnya
                    if (intval($value->workingPlayerCharId) <= 0 && intval($value->iwir) == 0) {
                        $value->farmingStatus = $oldFarmingStatus - 1;
                        $value->isWorking = 0;
                        $value->startWorkingOn = 0;
                        $value->finishWorkingOn = 0;
                        $value->isFinishWithDiamond = 0;
                        //$value->workingPlayerCharId = 0;
                        $value->workingSpan = '0 hours';

                        $isUpdating = true;
                    }
                }
            }

            $data[$key] = $value;
        }

        if ($isUpdating) {
            file_put_contents($this->filePath, json_encode($data));
            //MyDebugging::logger($data);
        }

        $this->regionData = $data;
        return (object) $data;
    }

    function __fetchRegionData() {
        $data = array();
        $isUpdating = false;
        foreach ($this->regionData as $key => $value) {
            $value = (object) $value;

            if ($value->isWorking == 1) {
                //-- cek kalo udah selesai working nya ya naikkan status farmingnya
                if (strtotime($value->finishWorkingOn) < time()) {
                    //-- increase farming status
                    $value->farmingStatus += 1;
                    $value->isWorking = 0;
                    $value->startWorkingOn = 0;
                    $value->finishWorkingOn = 0;
                    $value->isFinishWithDiamond = 0;
                    //$value->workingPlayerCharId = 0;
                    $value->workingSpan = '0 hours';

                    $isUpdating = true;
                }
            }
            $data[$key] = $value;
        }

        if ($isUpdating) {
            file_put_contents($this->filePath, json_encode($data));
        }

        $this->regionData = $data;
        return (object) $data;
    }

    /**
     * Simpan farming data di salah satu elemen
     *
     * @param $farmingData
     * @param $targetType; wood, stone or gold
     * @param $targetName = golder / wood/ stone
     */
    function saveFarmingTarget($farmingData, $targetName) {
        $regionData = (array) $this->regionData;
        $regionData[$targetName] = (array) $farmingData;

        file_put_contents($this->filePath, json_encode($regionData));

        $this->regionData = (object) $regionData;
    }

    /**
     * Perhitungan berapa coin yang di dapat setelah farming
     * Random coin sesuai dengan data master di target nya
     *
     * @param  $target integer
     *
     */
    function getRandomCoin($target) {
        $island = new stdClass();
        foreach ($this->masterdata as $value) {
            if (intval($value->id) === intval($this->regionId)) {
                $island = $value;
                break;
            }
        }

        $min = intval($island->resources->$target->min);
        $max = intval($island->resources->$target->max);

        //$average = floor(($min + max) / 2);
        //$result = rand($min, $max);
        //-- persentase otomatis
        $counter = 1;
        $temp = array();
        for ($i = $max; $i >= $min; $i--) {
            $val = $i;
            for ($j = 0; $j < $counter; $j++) {
                $temp[] = $val;
            }
            $counter = $counter + 1.5;
        }

        shuffle($temp);
        $randIdx = array_rand($temp, 1);

        $result = $temp[$randIdx];
        
       

        //-- dangerous user
        /* $dangerousId = array(4834, 4582, 3800, 3475, 3312, 3182, 2289, 2284, 2284, 1793, 1544, 1544, 1544, 1274, 936, 858, 19);
          $playerId = XMI::identifyRequest();
          if (in_array($playerId, $dangerousId)) {
          $result = rand($min, $average);
          } */

        return $result;
    }

    function checkIsCharWorking($playerCharId) {
        $result = false;
        $regiondata = $this->regionData;

        foreach ($regiondata as $value) {
            $value = (object) $value;
            $fms = intval($value->farmingStatus);

            if ($value->isWorking == 1) {
                if ($fms === 2 || $fms === 4) {
                    if (intval($value->workingPlayerCharId) === intval($playerCharId)) {
                        $result = true;
                        break;
                    }
                }
            }
        }

        return $result;
    }

    function getRegionPrice() {
        $region = new stdClass();
        foreach ($this->masterdata as $value) {
            if ($value->id == $this->regionId) {
                $region = $value;
                break;
            }
        }

        return intval($region->price->value);
    }

    function getMasterData() {
        $region = new stdClass();
        foreach ($this->masterdata as $value) {
            if ($value->id == $this->regionId) {
                $region = $value;
                break;
            }
        }

        return $region;
    }

}
