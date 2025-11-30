<?php

/**
 * Character Speciality
 */
class Character_Speciality {

    var $charId = 0;

    /**
     * @var object of redbean - eggcode
     */
    var $eggcodeObj = stdClass;
    var $isHaveBonusCoinMLM = false;
    var $isHaveLifeInjection = false;
    var $isHaveBonusIncubator = false;
    var $isHaveBonusDecor = false;
    var $specialityName = '';
    var $lifeInjection = 0;
    //-- injection target char code
    var $injectionTarget = '';
    //-- khusus orodocus
    var $isHaveBonusCoin = false;
    var $isMultipleSpeciality = false;
    var $isCanClaimed = false;
    var $bonusCoinWhenGoalMeet = 0;
    var $bonusIncubatorId = 0;
    var $claimInfo = '';

    /**
     * total golden egg yang berhasil di hatch dari eggcode ini.
     * default angka yang tak tercapai
     * @var integer
     */
    var $minGoalTarget = 100000;

    function __construct($eggcode) {
        $this->eggcodeObj = XMI::findOne('eggcode', 'code=?', array($eggcode));
        $this->charId = $this->eggcodeObj->char_id;

        $funcName = "char_" . $this->charId;

        //-- call function selected char
        $this->$funcName();
    }

    /**
     * Untuk di binding ke info pas buka pop up detail char
     * kasi tanda mana speciality yang bisa di tekan tombol claim
     *
     * orodocus dan nictis punya 2 speciality
     *
     * @return array of object
     */
    function fetchSpecialityActionInfo() {
        $output = array();

        $charService = new Character_Service($this->eggcodeObj->player_id);
        $charMaster = $charService->getChar($this->charId);

        $acs = new stdClass();
        $acs->isAvailable = intval($this->isCanClaimed);
        $acs->info = $charMaster->speciality;
        $acs->specialityName = $this->specialityName;

        $acs->aa = $this->eggcodeObj->s_tc;

        $output[] = $acs;

        if ($this->charId == 12) {
            $output = array();

            $acs = new stdClass();
            $acs->isAvailable = 0;
            $acs->info = 'Bonus holy incubator for 20 eggs hatched.';
            $acs->specialityName = 'getincubator';
            if ($this->eggcodeObj->s_lc != 'getincubator' && intval($this->eggcodeObj->used_by_premium_incubator) >= 20) {
                if (intval($this->eggcodeObj->s_tc) < 2) {
                    $acs->isAvailable = 1;
                }
            }
            $output[] = $acs;

            $acs = new stdClass();
            $acs->isAvailable = 0;
            $acs->info = 'Bonus 100 coin for 10 eggs hatched.';
            $acs->specialityName = 'specialcoin';
            if ($this->eggcodeObj->s_lc != 'specialcoin' && intval($this->eggcodeObj->used_by_premium_incubator) >= 10) {
                if (intval($this->eggcodeObj->s_tc) < 2) {
                    $acs->isAvailable = 1;
                }
            }
            $output[] = $acs;
        }

        if ($this->charId == 20) {
            $output = array();

            $acs = new stdClass();
            $acs->isAvailable = 0;
            $acs->info = 'Bonus 25 coin for every eggs hatched (after 10 eggs hatched).';
            $acs->specialityName = '';
            $output[] = $acs;

            $acs = new stdClass();
            $acs->isAvailable = 0;
            $acs->info = 'Gives extra 3 days of life to a monster.';
            $acs->specialityName = 'lifeinjection';
            if ($this->eggcodeObj->s_lc != 'lifeinjection') {
                if (intval($this->eggcodeObj->s_tc) == 0) {
                    $acs->isAvailable = 1;
                }
            }
            $output[] = $acs;
        }

        return $output;
    }

    /**
     * di inject ketika sudah ada penambahan used_by_premium_incubator
     * @return integer coin
     */
    function getBonusCoinFromMLMProgram() {
        $bonusCoin = 0;

        if (intval($this->minGoalTarget) < intval($this->eggcodeObj->used_by_premium_incubator)) {
            $bonusCoin = $this->bonusCoinWhenGoalMeet;
        }

        return $bonusCoin;
    }

    function fetchBonusSpeciality($specialityName) {
        $funcname = 'claim_' . $specialityName;

        //-- inject validasi speciality orodocus
        if ($this->charId == 12) {
            //-- validasi untuk getincubator
            if ($this->eggcodeObj->s_tc < 2 && $specialityName == 'getincubator') {
                if ($this->eggcodeObj->used_by_premium_incubator >= 20 && $this->eggcodeObj->s_lc != $specialityName) {
                    $this->isCanClaimed = true;
                    //return $this->$funcname();
                } else {
                    $this->isCanClaimed = false;
                }
            }

            //-- validasi untuk specialcoin
            if ($this->eggcodeObj->s_tc < 2 && $specialityName == 'specialcoin') {
                if ($this->eggcodeObj->used_by_premium_incubator >= 10 && $this->eggcodeObj->s_lc != $specialityName) {
                    $this->isCanClaimed = true;
                    //return $this->$funcname();
                } else {
                    $this->isCanClaimed = false;
                }
            }
        }

        return $this->$funcname();
    }

    /**
     * speciality ini hanya orodocus (charid=12)
     */
    function claim_specialcoin() {
        if (!$this->isCanClaimed) {
            return false;
        }
        $bonuscoin = 100;

        $player = XMI::load('player', $this->eggcodeObj->player_id);

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins + $bonuscoin;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = $player->diamonds;
        $blnc->description = 'bonus coin orodocus ';
        $blnc->ctype = 'coin';
        $blnc->cvalue = $bonuscoin;
        $blnc->cflow = 'plus';
        XMI::store($blnc);
        //-- ##
        //
        
        $player->coins += $bonuscoin;
        XMI::store($player);

        //-- naikkan jumlah claim eggcodechar
        $this->eggcodeObj->s_tc += 1;
        $this->eggcodeObj->s_lc = 'specialcoin';
        $this->eggcodeObj->total_coin += $bonuscoin;
        $this->eggcodeObj->bc_sc += $bonuscoin;
        XMI::store($this->eggcodeObj);

        $info = "You get $bonuscoin coins from " . $this->eggcodeObj->nickname;

        return $info;
    }

    function claim_lifeinjection() {
        if (!$this->isCanClaimed && !$this->isHaveLifeInjection) {
            return false;
        }
        $numDay = $this->lifeInjection;

        $targetCharObj = XMI::findOne('eggcode', 'code=?', array($this->injectionTarget));
        $targetCharObj->dead_on = date(serverDateFormat, strtotime($targetCharObj->dead_on . " + $numDay days"));

        //-- simpan di mysql
        XMI::store($targetCharObj);

        //-- simpan di folder player
        $charService = new Character_Service($targetCharObj->player_id);
        $array = $targetCharObj->export();
        $object = (object) $array;
        $charService->save($object);

        //-- naikkan jumlah claim eggcodechar
        $this->eggcodeObj->s_tc += 1;
        $this->eggcodeObj->s_lc = 'lifeinjection';
        XMI::store($this->eggcodeObj);

        $info = $targetCharObj->nickname . " got $numDay day additional life from " . $this->eggcodeObj->nickname;

        return $info;
    }

    function claim_getincubator() {
        if (!$this->isCanClaimed && !$this->isHaveBonusIncubator) {
            return false;
        }

        $incServ = new Incubator_Service($this->eggcodeObj->player_id);
        $incubator = $incServ->getIncubator($this->bonusIncubatorId);

        //-- naikkan jumlah incubator player
        $incubator->playerHave += 1;
        $incServ->save($incubator);

        //-- naikkan jumlah claim eggcodechar
        $this->eggcodeObj->s_tc += 1;
        $this->eggcodeObj->s_lc = 'getincubator';
        XMI::store($this->eggcodeObj);

        $info = "You get one " . $incubator->name . " from " . $this->eggcodeObj->nickname;

        return $info;
    }

    function claim_getdecoration() {
        if (!$this->isCanClaimed && !$this->isHaveBonusDecor) {
            return false;
        }

        $minId = 1;
        $maxId = 20;

        $decorService = new Decoration_Model();

        $bonusdecor1 = $decorService->getDecor(rand($minId, $maxId));
        $bonusdecor2 = $decorService->getDecor(rand($minId, $maxId));

        //--  masukkan ke inventory slot
        $inslotService = new InventorySlot($this->eggcodeObj->player_id);
        $inslotService->addItemDecor($bonusdecor1->id);
        $inslotService->addItemDecor($bonusdecor2->id);

        //-- naikkan jumlah claim eggcodechar
        $this->eggcodeObj->s_tc += 1;
        $this->eggcodeObj->s_lc = 'getdecoration';
        XMI::store($this->eggcodeObj);

        $info = "You got " . $bonusdecor1->name . " and " . $bonusdecor2->name . " from " . $this->eggcodeObj->nickname;
        $info .= ". Check your inventory slot.";

        return $info;
    }

    /**
     * "name": "ERP"
     * "Gives an extra day of life to a monster."
     */
    private function char_1() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isHaveLifeInjection = true;
        $this->lifeInjection = 1;
        $this->minGoalTarget = 0;
        $this->bonusIncubatorId = 2;
        $this->specialityName = 'lifeinjection';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    /**
     * "name": "SCOLOCLAW"
     * "Bonus stone incubator for 10 eggs hatched."
     */
    private function char_2() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = false;
        $this->minGoalTarget = 10;
        $this->bonusIncubatorId = 2;
        $this->specialityName = 'getincubator';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    private function char_3() {
        
    }

    /**
     * "name": "PLUA"
     * "Bonus 10 coin for every eggs hatched (after 10 eggs hatched)."
     */
    private function char_4() {
        $this->bonusCoinWhenGoalMeet = 10;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 10;
    }

    private function char_5() {
        
    }

    /**
     * "name": "KAYERITH"
     * "speciality": "Bonus 5 coin for every eggs hatched (after 10 eggs hatched)."
     */
    private function char_6() {
        $this->bonusCoinWhenGoalMeet = 5;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 10;
    }

    /**
     * "name": "STARKAD"
     * "speciality": "Bonus lava incubator for 15 eggs hatched."
     * Ditukar dengan speciality punya gnupi (2017-07-11)
     * Speciality dapet diamond
     */
    private function char_7() {
        /* -- di comment karna gak nge cek dari sini lagi speciality nya
          $this->bonusCoinWhenGoalMeet = 0;
          $this->isMultipleSpeciality = false;
          $this->isHaveBonusCoinMLM = false;
          $this->minGoalTarget = 15;
          $this->bonusIncubatorId = 3;
          $this->specialityName = 'getincubator';
          //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
          //-- check bisa di claim gak speciality nya ?
          if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
          $this->isCanClaimed = true;
          } else {
          $this->isCanClaimed = false;
          }
         */
    }

    /**
     * "name": "ASKETIL"
     * "A prize of mini incubator after Asketil is hatched."
     */
    private function char_8() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = false;
        $this->minGoalTarget = 0;
        $this->bonusIncubatorId = 1;
        $this->specialityName = 'getincubator';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) > 0) {
            $this->isCanClaimed = false;
        } else {
            $this->isCanClaimed = true;
        }
    }

    /**
     * "name": "GLAUCA"
     * "Bonus 8 coin for every eggs hatched (after 15 eggs hat0ched)."
     */
    private function char_9() {
        $this->bonusCoinWhenGoalMeet = 8;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 15;
    }

    /**
     * GNUPI
     * 2017-07-11 tukar specialiaty dengan starkad
     */
    private function char_10() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = false;
        $this->minGoalTarget = 15;
        $this->bonusIncubatorId = 3;
        $this->specialityName = 'getincubator';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    /**
     * "name": "KRYTENITES"
     * "Gives extra 2 days of life to a monster (after 10 eggs hatched)."
     */
    private function char_11() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isHaveLifeInjection = true;
        $this->lifeInjection = 2;
        $this->minGoalTarget = 10;
        $this->specialityName = 'lifeinjection';

        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    /**
     * "name": "ORODOCUS"
     * "Bonus holy incubator for 20 eggs hatched. Bonus 100 coin for 10 eggs hatched."
     */
    private function char_12() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isMultipleSpeciality = true;
        $this->isHaveBonusCoinMLM = false;
        $this->minGoalTarget = 10;
        $this->bonusIncubatorId = 4;
        $this->specialityName = 'getincubator';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        /* if (intval($this->eggcodeObj->s_tc) < 2 && intval($this->minGoalTarget) < intval($this->eggcodeObj->used_by_premium_incubator)) {
          $this->isCanClaimed = true;
          } else {
          $this->isCanClaimed = false;
          } */
    }

    /**
     * "name": "AEREL"
     * "Bonus 12 coin for every eggs hatched (after 10 eggs hatched)."
     */
    private function char_13() {
        $this->bonusCoinWhenGoalMeet = 12;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 10;
    }

    /**
     * "name": "EROGLU"
     * "Bonus 10 coin for every eggs hatched (after 5 eggs hatched)."
     */
    private function char_14() {
        $this->bonusCoinWhenGoalMeet = 10;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 5;
    }

    /**
     * "name": "RHADON"
     * "Prize of 2 decoration items after Rhadon is hatched."
     */
    private function char_15() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isHaveBonusDecor = true;
        $this->minGoalTarget = 0;
        $this->specialityName = 'getdecoration';

        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    /**
     * "name": "CHIRON"
     * "Bonus 15 coin for every eggs hatched (after 15 eggs hatched)."
     */
    private function char_16() {
        $this->bonusCoinWhenGoalMeet = 15;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 15;
    }

    /**
     * "name": "LYTH"
     * "speciality": "Gives extra 2 days of life to a monster."
     */
    private function char_17() {
        $this->bonusCoinWhenGoalMeet = 0;
        $this->isHaveLifeInjection = true;
        $this->lifeInjection = 2;
        $this->minGoalTarget = 0;
        $this->specialityName = 'lifeinjection';

        //-- check bisa di claim gak speciality nya ?
        if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
            $this->isCanClaimed = true;
        } else {
            $this->isCanClaimed = false;
        }
    }

    /**
     * "name": "DRAKKAR"
     * "Bonus 18 coin for every eggs hatched (after 10 eggs hatched)."
     */
    private function char_18() {
        $this->bonusCoinWhenGoalMeet = 18;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 10;
    }

    /**
     * "name": "AQUILA"
     * "Bonus 18 coin for every eggs hatched (after 10 eggs hatched)."
     */
    private function char_19() {
        $this->bonusCoinWhenGoalMeet = 18;
        $this->isMultipleSpeciality = false;
        $this->isHaveBonusCoinMLM = true;
        $this->minGoalTarget = 10;
    }

    /**
     * "name": "NICTIS"
     * "Bonus 25 coin for every eggs hatched (after 10 eggs hatched). Gives extra 3 days of life to a monster."
     */
    private function char_20() {
        $this->bonusCoinWhenGoalMeet = 25;
        $this->isHaveLifeInjection = true;
        $this->lifeInjection = 2;
        $this->minGoalTarget = 10;
        $this->isHaveBonusCoinMLM = true;
        $this->isMultipleSpeciality = true;

        $this->specialityName = 'lifeinjection';
        //$this->claimInfo = "You get one mini incubator from " . $this->eggcodeObj->nickname;
        //-- check bisa di claim gak speciality nya ?
        /* if (intval($this->eggcodeObj->s_tc) <= 0 && intval($this->minGoalTarget) <= intval($this->eggcodeObj->used_by_premium_incubator)) {
          $this->isCanClaimed = true;
          } else {
          $this->isCanClaimed = false;
          } */
    }

}
