<?php

/**
 * Character
 */
class Character {

    var $masterdata = array();

    function __construct() {
        $this->loadMasterData();
    }

    function loadMasterData() {
        //-- fetch master data of characters
        $jsonFile = file_get_contents(BASEPATH . '/masterdata/characters.json');
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
    }

    function getCharByGrade($gradeType) {
        /*
          masterdata = this.getAllData();
          _listdata = [];
          for (var idx = 0; idx < masterdata.length; idx++) {
          var a = String(masterdata[idx].stats.grade).toLowerCase();
          var b = String(grade).toLowerCase();
          if (a === b) {
          _listdata.push(masterdata[idx]);
          }
          };
          return _listdata;
         */

        $lisdata = array();
        if (count($this->masterdata) <= 0) {
            return $lisdata;
        }

        foreach ($this->masterdata as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['grade']);
            $b = strtolower($gradeType);

            if (strtolower($a == $b)) {
                $lisdata[] = $value;
            }
        }
        return $lisdata;
    }

    function getChar($id) {
        foreach ($this->masterdata as $value) {
            if (intval($value->id) === intval($id)) {
                return $value;
            }
        }
    }

    private function by_incubator_1() {
        $commonDestroyer = array();
        $commonExplorer = array();
        //$orodocus = array();
        $destroyer = 21;
        $explorer = 1;
        
        $chardata = array();

        $gnupi = new stdClass();
        $eos = new stdClass();

        $commonChar = $this->getCharByGrade('D');

        //-- inisiasi common char destroyer; kecuali gnupi=10 dan eos=5
        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('destroyer');

            $isNotGnupiAndEos = true;

            if (intval($value->id) === 5) {
                $isNotGnupiAndEos = false;
                $eos = $value;
            }

            if (intval($value->id) === 10) {
                $isNotGnupiAndEos = false;
                $gnupi = $value;
            }


            if (strtolower($a === $b) && $isNotGnupiAndEos) {
                $commonDestroyer[] = $value;
            }
        }

        //-- inisiasi common char explorer
        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('explorer');

            if (strtolower($a == $b)) {
                $commonExplorer[] = $value;
            }
        }
       
        //-- masukkan $commonDestroyer ke $chardata
        foreach ($commonDestroyer as $key => $value) {
            for ($j = 0; $j < $destroyer; $j++) {
                $chardata[] = $value;
            }
        }
                
        //-- masukkan $commonExplorer ke $chardata
        foreach ($commonExplorer as $key => $value) {
            for ($j = 0; $j < $explorer; $j++) {
                $chardata[] = $value;
            }
        }     
        
        //-- masukkan $gnupi ke $chardata
        for ($a = 1; $a < 10; $a++) {
            $chardata[] = $gnupi;
        }
              
        //-- masukkan $eos ke $chardata
        $chardata[] = $eos;
             
        //shuffle($chardata);
        //print_r($chardata);
        $random = array_rand($chardata, 1);
        
        //echo count($chardata) . '<br>';
        return $chardata[$random];
    }

    private function by_incubator_2() {
        $commonDestroyer = array();
        $commonExplorer = array();
        //$orodocus = array();
        $destroyer = 15;
        $explorer = 1;

        $commonChar = $this->getCharByGrade('D');

        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('destroyer');

            if (strtolower($a == $b)) {
                $commonDestroyer[] = $value;
            }
        }
        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('explorer');

            if (strtolower($a == $b)) {
                $commonExplorer[] = $value;
            }
        }

        foreach ($commonDestroyer as $key => $value) {
            for ($j = 0; $j < $destroyer; $j++) {
                $chardata[] = $value;
            }
        }
        foreach ($commonExplorer as $key => $value) {
            for ($j = 0; $j < $explorer; $j++) {
                $chardata[] = $value;
            }
        }

        //-- inject orodocus
        $orodocus = $this->getChar(12);
        for ($i = 0; $i < 4; $i++) {
            $chardata[] = $orodocus;
        }

        //shuffle($chardata);
        //shuffle($chardata);
        //shuffle($chardata);
        //print_r($shuffledata);
        $random = array_rand($chardata, 1);
        return $chardata[$random];
    }

    private function by_incubator_1_2() {
        $commonDestroyer = array();
        $commonExplorer = array();
        $orodocus = array();
        $destroyer = 15;
        $explorer = 1;

        $commonChar = $this->getCharByGrade('D');

        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('destroyer');

            if (strtolower($a == $b)) {
                $commonDestroyer[] = $value;
            }
        }
        foreach ($commonChar as $key => $value) {
            $stats = (array) $value->stats;
            $a = strtolower($stats['job']);
            $b = strtolower('explorer');

            if (strtolower($a == $b)) {
                $commonExplorer[] = $value;
            }
        }

        foreach ($commonDestroyer as $key => $value) {
            for ($j = 0; $j < $destroyer; $j++) {
                $chardata[] = $value;
            }
        }
        foreach ($commonExplorer as $key => $value) {
            for ($j = 0; $j < $explorer; $j++) {
                $chardata[] = $value;
            }
        }

        //-- inject orodocus
        $orodocus = $this->getChar(12);
        for ($i = 0; $i < 4; $i++) {
            $chardata[] = $orodocus;
        }

        //shuffle($chardata);
        //shuffle($chardata);
        //shuffle($chardata);
        //print_r($shuffledata);
        $random = rand(0, 114);
        return $chardata[$random];
    }

    private function by_incubator_4() {
        $epic = 10;
        $rare = 90;

        $gradeB = $this->getCharByGrade('B');
        $gradeC = $this->getCharByGrade('C');

        $charlimit = ceil($rare / count($gradeC));
        for ($i = 0; $i < count($gradeC); $i++) {
            for ($j = 0; $j < $charlimit; $j++) {
                $chardata[] = $gradeC[$i];
            }
        }

        $charlimit2 = ceil($epic / count($gradeB));
        for ($i = 0; $i < count($gradeB); $i++) {
            for ($j = 0; $j < $charlimit2; $j++) {
                $chardata[] = $gradeB[$i];
            }
        }
        //shuffle($chardata);
        //shuffle($chardata);
        //shuffle($chardata);

        $random = rand(0, 99);
        return $chardata[$random];
    }

    private function by_incubator_3() {
        $rare = 10;
        $common = 90;

        $gradeC = $this->getCharByGrade('C');
        $gradeD = $this->getCharByGrade('D');

        $charlimit = ceil($common / count($gradeD));
        for ($i = 0; $i < count($gradeD); $i++) {
            for ($j = 0; $j < $charlimit; $j++) {
                $chardata[] = $gradeD[$i];
            }
        }

        $charlimit2 = ceil($rare / count($gradeC));
        for ($i = 0; $i < count($gradeC); $i++) {
            for ($j = 0; $j < $charlimit2; $j++) {
                $chardata[] = $gradeC[$i];
            }
        }
        //shuffle($chardata);
        //shuffle($chardata);
        shuffle($chardata);

        $random = array_rand($chardata, 1);
        return $chardata[$random];
    }

    private function by_incubator_5() {
        $legend = 2;
        $epic = 98;

        $gradeA = $this->getCharByGrade('A');
        $gradeB = $this->getCharByGrade('B');

        $charlimit = ceil($epic / count($gradeB));
        for ($i = 0; $i < count($gradeB); $i++) {
            for ($j = 0; $j < $charlimit; $j++) {
                $chardata[] = $gradeB[$i];
            }
        }

        $charlimit2 = ceil($legend / count($gradeA));
        for ($i = 0; $i < count($gradeA); $i++) {
            for ($j = 0; $j < $charlimit2; $j++) {
                $chardata[] = $gradeA[$i];
            }
        }

        //shuffle($chardata);
        //shuffle($chardata);
        //shuffle($chardata);

        $random = array_rand($chardata, 1);
        return $chardata[$random];
    }

    /**
     * @param integer $incubatorId
     */
    function getHatchedCharacter($incubatorId) {
        $output = new stdClass();

        $incId = intval($incubatorId);

        switch ($incId) {
            case 1:
                $output = $this->by_incubator_1();
                break;
            case 2:
                $output = $this->by_incubator_1();
                break;
            case 3:
                $output = $this->by_incubator_3();
                break;
            case 4:
                $output = $this->by_incubator_4();
                break;
            case 5:
                $output = $this->by_incubator_5();
                break;
        }

        //$funcname = 'by_incubator_' . $incubatorId;
        //$output = $this->$funcname();

        return $output;
    }

}

/**
 * Player Characters
 */
class Character_Service extends Character {

    var $playerChars = array();
    var $playerId = 0;
    var $filepath = '';
    var $masterdata = array();

    /**
     * Untuk inisialisasi player char di folder
     * @return stdclass array player chars
     */
    private function initPlayerChars() {
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $this->filepath = $directoryPath . '/characters.data';
        if (!is_file($this->filepath)) {
            file_put_contents($this->filepath, '[]');
        }
        $file = file_get_contents($this->filepath);
        $output = json_decode($file);

        $this->playerChars = $output;
        return $output;
    }

    function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }

        $this->loadMasterData();
        $this->initPlayerChars();

        return $this->playerChars;
    }

    function getCharsInStage($environtmentId) {
        //-- environtmentId
        $listdata = array();
        foreach ($this->playerChars as $value) {
            if ($value->stage == $environtmentId) {
                $listdata[] = $value;
            }
        }
        return $listdata;
    }

    function save($playerCharObject) {
        $directoryPath = Player_Model::getDirectory();
        $fpath = $directoryPath . '/characters.data';

        $listdata = (array) $this->playerChars;
        foreach ($listdata as $key => $val) {
            $pca = (array) $playerCharObject;
            $value = (array) $val;
            if (intval($value['id']) === intval($pca['id'])) {
                unset($listdata[$key]);
            }
        }
        $listdata[] = $playerCharObject;
        $this->playerChars = (object) $listdata;

        return file_put_contents($fpath, json_encode(array_values($listdata)));
    }

    /**
     * Binding ulang data char
     * char ada disimpan di folder player dan di database eggcode
     * Pastikan datanya sinkron
     * di database property id gak bisa kembar, tapi kalau di file folder ya bisa aja
     * cati cara untuk mencegah hal tersebut
     * @return 
     */
    function getAllPlayerCharacters() {
        $this->validateCharMasterpiece();

        $data = $this->initPlayerChars();
        $deathChar = 0;

        $sqldata = array();
        $tempChar = array();
        $duplicateChar = array();
        foreach ($data as $key => $value) {
            //-- if already dead, delete this char and update its mysql
            if (strtotime($value->dead_on) < time()) {
                //echo date(serverDateFormat, strtotime($value->dead_on)). ' '. date(serverDateFormat);
                //echo $value->nickname;

                /*
                  XMI::exec("UPDATE eggcode
                  SET is_still_alive = 0
                  WHERE id=?", array($value->id));
                 */
                $sql = "UPDATE eggcode 
				SET is_still_alive = 0
				WHERE id='$value->id'";

                $sqldata[] = $sql;

                unset($data[$key]);
                $deathChar++;
            }

            //-- inject fix bug validasi ada gak char yg duplikat
            if (!in_array($value->id, $tempChar)) {
                $tempChar[] = $value->id;
            } else {
                $duplicateChar[] = $value->id;
            }

            $value->dead_on_clientFormat = date(clientDateFormat, strtotime($value->dead_on));
        }

        if ($deathChar > 0) {
            XMI::begin();
            try {
                if (count($sqldata) > 0) {
                    foreach ($sqldata as $key => $value) {
                        XMI::exec($value);
                    }
                }

                $directoryPath = Player_Model::getDirectory();
                $fpath = $directoryPath . '/characters.data';
                file_put_contents($fpath, json_encode(array_values($data)));

                XMI::commit();
            } catch (Exception $e) {
                XMI::rollback();
                $app->halt('500', $e->getMessage());
                $app->stop();
            }
            XMI::close();
        }
        return $data;
    }

    /**
     * to get player char
     *
     * @param $playerCharId ;
     * @return player char object
     */
    function getPlayerChar($playerCharId) {
        $listdata = $this->playerChars;
        $char = new stdClass();

        foreach ($listdata as $value) {
            if ($value->id == $playerCharId) {
                $char = $value;

                break;
            }
        }

        $master = $this->getChar($char->char_id);
        $char2 = (array) $char;
        $master2 = (array) $master;

        unset($master2['id']);

        $output = array_merge($char2, $master2);
        $output2 = (object) $output;

        return $output2;
    }

    /**
     * Menghapus char kepunyaan si player di folder
     * Di database gak di delete, hanya di ubah status still alive saja
     * Eggcode char masih dibutuhkan di db, untuk validasi code gak boleh kembar
     *
     * @param integer $playerCharId
     */
    function deleteChar($playerCharId) {
        $fpath = $this->filepath;

        $listdata = $this->playerChars;
        foreach ($listdata as $key => $value) {
            if ($value->id == $playerCharId) {
                unset($listdata[$key]);
            }
        }

        return file_put_contents($fpath, json_encode(array_values($listdata)));
    }

    /**
     * Untuk mengecek apakah ada char player yang sudah selesai building masterpiece
     * Di tiap region
     */
    function validateCharMasterpiece() {
        $jumlahRegion = 4;
        for ($i = 1; $i <= $jumlahRegion; $i++) {
            $mserv = new Masterpiece($i, $this->playerId);
            $mserv->fetchData();
        }
    }

}
