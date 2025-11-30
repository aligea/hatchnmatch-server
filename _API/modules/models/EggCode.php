<?php

/**
 * This class used for after player hatch with premium incubator
 * so the parent of egg code must get reward, bonus, coin etc.
 *
 * ## update gak usah pake save child lagi (02-06-2017)
 * @important make sure this class used after validation
 *
 * @param string parent of egg code hatched
 */
class EggCodeBusiness {

    /**
     * @var ORM object of eggcode in database.
     */
    private $oEggCode = null;

    /**
     * @var ORM object of player in database
     */
    private $oPlayer = null;

    /**
     * @var array of data in $codeFilePath
     */
    private $childrenData = array();

    /**
     * @var file path this egg code, in private directory of owner code
     * @example [BASEPATH]/playerdata/[encryptedTextOfPlayerId]/ABCD1234.data
     */
    private $codeFilePath = '';

    /**
     * @param string parent of egg code hatched
     */
    function __construct($parentCode) {
        $eggCode = XMI::findOne('eggcode', "code=?", array($parentCode));
        $player = XMI::load('player', $eggCode->player_id);

        //-- inject error handler karna eggcode yang digunakan punya orang yang sudah tidak main lagi
        if (!$player->id) {
            $p1 = XMI::findOne('player', "uuid='NA'");
            if ($p1->id > 0) {
                $player = $p1;
            } else {
                $player = XMI::dispense('player');
                $player->uuid = 'NA';
            }
        }

        //-- create player folder if not exist
        $direcoryName = Player_Model::getPlayerDirectoryName($eggCode->player_id);
        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/playerdata/';
        $directoryPath .= $direcoryName;

        if (!is_dir($directoryPath)) {
            mkdir($directoryPath);
        }

        $fname = $directoryPath . "/" . $eggCode->code . ".log";
        if (!is_file($fname)) {
            //file_put_contents($fname, '[]');
        }

        $file = file_get_contents($fname);
        $chidrenData = json_decode($file);

        $this->oEggCode = $eggCode;
        $this->oPlayer = $player;
        //$this->childrenData = $chidrenData;
        $this->childrenData = array();
        $this->codeFilePath = $fname;
    }

    /**
     * The owner of  parent egg code, will get bonus every 10 premium user that used the parent code
     * The bonus is get 1 stone incubator (incubator id = 2)
     *
     * @return false if failed
     * @see file_put_contents
     *
     * @todo how to calculate this ?
     * @todo the best way to test this code ?
     * @todo make sure used_by_hatcher after increment
     */
    private function calculateBonusEvery10Egg() {
        $eggCode = $this->oEggCode;

        //-- inject validation, to prevent the human error
        if (intval($eggCode->used_by_premium_incubator) % 10 != 0 && intval($eggCode->used_by_premium_incubator) < 10) {
            return false;
        }

        $incubatorService = new Incubator_Service($eggCode->player_id);
        $stoneIncubatorOfPlayer = $incubatorService->getIncubator(2);
        $stoneIncubatorOfPlayer->playerHave = intval($stoneIncubatorOfPlayer->playerHave + 1);

        return $incubatorService->save($stoneIncubatorOfPlayer);
    }

    /**
     * Untuk menghitung bonus untuk silver eggcode
     * setiap silver eggcode punya 5 children silver maka dapet bonus 1 mini incubator
     */
    private function calculateBonusForSilverToSilver() {
        $eggCode = $this->oEggCode;

        //-- inject validation, to prevent the human error
        if (intval($eggCode->used_by_free_incubator) % 5 != 0 && intval($eggCode->used_by_free_incubator) < 5) {
            return false;
        }

        $incubatorService = new Incubator_Service($eggCode->player_id);
        $miniIncubatorOfPlayer = $incubatorService->getIncubator(1);
        $miniIncubatorOfPlayer->playerHave = intval($miniIncubatorOfPlayer->playerHave) + 1;

        return $incubatorService->save($miniIncubatorOfPlayer);
    }

    /**
     * Untuk menghitung bonus untuk setiap telur yang di hatch
     * Setiap telur yang di hatch 5x maka dapet bonus mini incubator
     */
    private function calculateBonusMiniIncubator() {
        $eggCode = $this->oEggCode;

        //-- inject validation, to prevent the human error
        if (intval($eggCode->used_by_hatcher) % 5 != 0 && intval($eggCode->used_by_hatcher) < 5) {
            return false;
        }

        $incubatorService = new Incubator_Service($eggCode->player_id);
        $miniIncubatorOfPlayer = $incubatorService->getIncubator(1);
        $miniIncubatorOfPlayer->playerHave = intval($miniIncubatorOfPlayer->playerHave) + 1;

        return $incubatorService->save($miniIncubatorOfPlayer);
    }

    /**
     * Processing if the parent code have new child
     *
     * @todo increasing coin of player (the owner parent code)
     * @todo increasing counter hatched egg by premium incubator
     * @todo calculating bonus every 10 hatched egg
     * @todo
     *
     * @param string $child code. The egg code
     * @param string $eggclass. golden or silver
     *
     */
    function addChild($newChildCode, $eggclass, $inc) {
        //-- declaration of variabel for this
        $eggCode = $this->oEggCode;
        $player = $this->oPlayer;

        //-- calculate increment counter hatched egg
        $eggCode->used_by_hatcher = intval($eggCode->used_by_hatcher) + 1;

        if ($eggclass == 'golden' && $inc != 1) {
            $eggCode->used_by_premium_incubator = intval($eggCode->used_by_premium_incubator) + 1;
        } else {
            $eggCode->used_by_free_incubator = intval($eggCode->used_by_free_incubator) + 1;
        }

        //-- jika parent = golden ; children = golden
        if ($eggCode->eggclass == 'golden' && $eggclass == 'golden') {
            //-- calculating increment golden egg
            $eggCode->total_coin += XMI::coinPerHatch();

            if ($inc != 1) {
                //-- calculate increment coin of player
                $player->coins += XMI::coinPerHatch();
            }

            //-- calculate bonus every 10 hatched egg - make sure used_by_premium after increment
            /* if ($eggCode->used_by_premium_incubator % 10 == 0 && $eggCode->eggclass == 'silver') {
              $this->calculateBonusEvery10Egg();
              } */
        }

        //-- jika parent = sliver ; children = golden
        if ($eggCode->eggclass == 'silver' && $eggclass == 'golden') {
            //-- calculating increment golden egg with 0
            //$eggCode->total_coin += 0;
            //-- calculate increment coin of player with 0
            //$player->coins += 0;

            $jumlahdihatch = intval($eggCode->used_by_premium_incubator);
            //-- calculate bonus every 10 hatched egg - make sure used_by_premium after increment
            if ($jumlahdihatch % 10 == 0 && $eggCode->eggclass == 'silver' && $jumlahdihatch >= 10) {
                $this->calculateBonusEvery10Egg();
            }
        }

        if($eggCode->used_by_hatcher % 5 === 0 && $eggCode->used_by_hatcher >= 5){
            $this->calculateBonusMiniIncubator();
        }
        
        //-- save updated parent eggcode
        $hasId = XMI::store($eggCode);

        //-- save updated player after +coinPerhatch
        $isSuccessId = XMI::store($player);

        //-- this is subtitute of try catch query transactions
        if (intval($hasId) > 0 && intval($isSuccessId) > 0) {
            //$this->saveChild($newChildCode, $eggclass);

            //-- mulai perhitungan speciality MLM, setelah perhitungan sebelumnya selesai, disimpan.
            if ($eggclass == 'golden' && $eggCode->eggclass == 'golden') {
                $csp = new Character_Speciality($eggCode->code);
                if ($csp->isHaveBonusCoinMLM) {
                    $bonus = $csp->getBonusCoinFromMLMProgram();

                    $eggCode->total_coin += $bonus;
                    $eggCode->bc_sc += $bonus;
                    XMI::store($eggCode);

                    $player->coins += $bonus;
                    XMI::store($player);
                }
            }
        }
    }

    /**
     * To save the children of this parent code
     *
     * @param $newChildCode;
     * @param $eggclass  ; contains golden or silver
     *
     */
    private function saveChild($newChildCode, $eggclass) {
        $chidrenData = $this->childrenData;
        $child = new stdClass();
        $child->code = $newChildCode;
        $child->eggclass = $eggclass;

        foreach ($chidrenData as $key => $value) {
            if ($value->code == $newChildCode) {
                unset($chidrenData[$key]);
            }
        }
        $chidrenData[] = $child;
        return file_put_contents($this->codeFilePath, json_encode(array_values($chidrenData)));
    }

}
