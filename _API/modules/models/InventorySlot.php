<?php

/**
 * Segala urusan Inventory Slot di island
 * @param integer playerId; optional
 */
class InventorySlot {

    var $playerId = 0;
    var $pathfile = '';
    var $inventorySlotPlayer = array();

    function __construct($playerId = null) {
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

        $this->pathfile = $directoryPath . "/inventoryslot.data";
        if (!is_file($this->pathfile)) {
            file_put_contents($this->pathfile, '[]');
        }

        $file = file_get_contents($this->pathfile);
        $this->inventorySlotPlayer = json_decode($file);

        if (count($this->inventorySlotPlayer) <= 0) {
            $this->setupNewData();
        }
    }

    function fetchAllData() {
        $listdata = $this->inventorySlotPlayer;
        usort($listdata, function($a, $b) {
            if ($a->id == $b->id) {
                return 0;
            }
            return ($a->id < $b->id) ? -1 : 1;
        });
        foreach ($listdata as $key => $value) {
            $imageUrls = (array) $value->imageUrl;
            if ($value->isAvailable == 1) {
                $value->image = $imageUrls[0];
            } else {
                $value->image = $imageUrls[1];
            }

            //-- normalisasi gambar isi item di inventory slot
            if (!$value->isEmpty && $value->contentType == 'decoration') {
                $dServ = new Decoration_Model();
                $decorObj = $dServ->getDecor($value->activeDecorId);
                $decorImageUrls = (array) $decorObj->imageUrl;

                $value->image = $decorImageUrls[0];
            }
            $listdata[$key] = $value;
        }

        $this->inventorySlotPlayer = $listdata;
        return $listdata;
    }

    function setupNewData() {
        $listdata = array();
        $totalSlot = 25;
        $freeSlot = 10;

        //--create untuk freeslot
        for ($i = 1; $i <= 10; $i++) {
            $invslot = new stdClass();
            $invslot->id = $i;
            $invslot->isEmpty = 1;
            $invslot->isAvailable = 1;
            $invslot->activeDecorId = 0;
            //$invslot->activeEquipmentId = 0;
            $invslot->eqId = 0;

            //-- content type = none, decoration, equipment
            $invslot->contentType = 'none';
            $invslot->imageUrl = array(
                'asset/img/icons/inventory_slot_empty.png',
                'asset/img/icons/Locked.png'
            );

            $listdata[] = $invslot;
        }

        //--create untuk locked slot
        for ($i = 11; $i <= 25; $i++) {
            $invslot = new stdClass();
            $invslot->id = $i;
            $invslot->isEmpty = 1;
            $invslot->isAvailable = 0;
            $invslot->activeDecorId = 0;
            $invslot->eqId = 0;
            $invslot->imageUrl = array(
                'asset/img/icons/inventory_slot_empty.png',
                'asset/img/icons/Locked.png'
            );
            $listdata[] = $invslot;
        }

        file_put_contents($this->pathfile, json_encode(array_values($listdata)));

        $this->inventorySlotPlayer = $listdata;
    }

    function getInventorySlot($invSlotId) {
        $obj = null;
        foreach ($this->inventorySlotPlayer as $key => $value) {
            if ($value->id == $invSlotId) {
                $obj = $value;
                break;
            }
        }
        return $obj;
    }

    /**
     * @return object inventory slot , null if nott found
     */
    function getAvailableSlot() {
        $invSlot = null;
        $listdata = $this->fetchAllData();
        foreach ($listdata as $key => $value) {
            if ($value->isAvailable == 1 && $value->isEmpty == 1) {
                $invSlot = $value;
                break;
            }
        }
        return $invSlot;
    }

    /**
     * @param object decor
     * @see lihat setupNewData
     */
    function addItemDecor($decorId) {
        $availableInvSlot = $this->getAvailableSlot();
        if (!$availableInvSlot) {
            return true;
        }

        $availableInvSlot->isEmpty = 0;
        $availableInvSlot->activeDecorId = $decorId;
        $availableInvSlot->eqId = 0;
        $availableInvSlot->contentType = 'decoration';

        $this->save($availableInvSlot);
        return $availableInvSlot;
    }

    /**
     * Untuk memasukkan item equipment ke inventory
     * @param equipment id
     * @return inventory slot object yang digunakan
     */
    function addItemEquipment($eqId) {
        $availableInvSlot = $this->getAvailableSlot();
        if (!$availableInvSlot) {
            return true;
        }
        $availableInvSlot->isEmpty = 0;
        $availableInvSlot->activeDecorId = 0;
        $availableInvSlot->eqId = $eqId;
        $availableInvSlot->contentType = 'equipment';

        $this->save($availableInvSlot);
        return $availableInvSlot;
    }

    /**
     * untuk mengetahui jumlah slot yang sudah ada isinya
     * @return int
     */
    function getTotalItemInSlot() {
        $counter = 0;
        $data = $this->inventorySlotPlayer;
        foreach ($data as $key => $value) {
            //	!list[i].isEmpty
            if (!$value->isEmpty) {
                $counter += 1;
            }
        }
        return $counter;
    }

    /**
     * Untuk mengambil jumlah inventory slot yang available
     * @return int
     */
    function getTotalAvailableSlot() {
        $counter = 0;
        $data = $this->inventorySlotPlayer;
        foreach ($data as $key => $value) {
            //	!list[i].isEmpty
            if ($value->isAvailable == 1) {
                $counter += 1;
            }
        }
        return $counter;
    }

    /**
     * Store inventory slot object based on player
     * Update if object is exsist
     * Insert if new object
     * @param object stdclass of specific inventory slot player
     */
    function save($invSlotObj) {
        $fpath = $this->pathfile;

        $listdata = $this->inventorySlotPlayer;
        foreach ($listdata as $key => $value) {
            if ($value->id == $invSlotObj->id) {
                unset($listdata[$key]);
            }
        }
        $listdata[] = $invSlotObj;

        $this->inventorySlotPlayer = $listdata;
        return file_put_contents($fpath, json_encode(array_values($listdata)));
    }

    /**
     * langsung update semua inventory slot
     *
     */
    function purchaseFiveSlot() {
        $data = $this->inventorySlotPlayer;
        $counter = 0;
        foreach ($this->inventorySlotPlayer as $key => $value) {
            if ($counter === 5) {
                break;
            }
            if (!$value->isAvailable) {
                $value->isAvailable = 1;
                $counter++;
            }
        }
        return file_put_contents($this->pathfile, json_encode(array_values($this->inventorySlotPlayer)));
    }

}
