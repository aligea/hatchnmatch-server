<?php

/**
 * Description of Guard_Controller
 *
 * @author ali
 */
class AttackGuard_Controller {

    static function fetchAttackGuardData() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        if ($request->params('pid') > 0) {
            $playerId = $request->params('pid');
        }

        $agserv = new AttackGuard_Service($playerId);
        $value = $agserv->fetchData();

        $output = array(
            'AttackGuard' => $value
        );
        echo json_encode($output);
    }

    static function setGuard() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $guardIds = (array) $request->params('gids');

        $agserv = new AttackGuard_Service($playerId);
        $guards = array();

        $gsid = 1;
        foreach ($guardIds as $gid) {
            $guards['slot' . $gsid] = $agserv->checkGuard($gid);
            $gsid++;
        }
        $agserv->saveGuards($guards);

        $output = array(
            'AttackGuard' => $agserv->fetchData()
        );
        echo json_encode($output);
    }

    static function getOpponents() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = 19;
        $agserv = new AttackGuard_Service($playerId);
    }

    public static function refillEnergy() {
        $app = \Slim\Slim::getInstance();
        //$request = $app->request();

        $playerId = XMI::identifyRequest();
        // $regionId = 0;

        $player = XMI::load('player', $playerId);

        $agserv = new AttackGuard_Service($playerId);
        $price = 15;

        if (intval($player->diamonds) < $price) {
            return false;
        }

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = $player->coins;
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = intval($player->diamonds) - intval($price);
        $blnc->description = 'attack refill energy';
        $blnc->ctype = 'diamond';
        $blnc->cvalue = $price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        //-- kurangi diamond player
        $player->diamonds = intval($player->diamonds) - $price;

        //-- tambahkan energi player jadi 5
        $agserv->data['ae_v'] = 5;
        $agserv->data['ae_t'] = date(clientDateFormat);



        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);

            //-- simpan attack  data
            file_put_contents($agserv->filePath, json_encode($agserv->data));

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $output = array(
            'AttackGuard' => $agserv->fetchData(),
            'PlayerInfo' => Player_Model::getPlayerInfo()
        );
        echo json_encode($output);
    }

}

/**
 * Attack Guard Service
 */
class AttackGuard_Service {

    var $playerId = 0;
    var $filePath = '';
    var $data = array();

    /**
     *
     * @var type ORM Redbean object
     */
    //var $oPlayer;

    function __construct($playerId = null) {
        if ($playerId === null) {
            $this->playerId = XMI::identifyRequest();
        } else {
            $this->playerId = $playerId;
        }

        $this->initialize();
    }

    function initialize() {
        $directoryPath = Player_Model::getDirectory($this->playerId);
        $this->filePath = $directoryPath . '/attack-guard.json';

        if (!is_file($this->filePath)) {
            $this->createAttackGuard();
        }

        //$this->oPlayer = XMI::load('player', $this->playerId);
        $this->fetchData();
    }

    function createAttackGuard() {
        //-- cari si player sekarang sudah di region apa
        $row = XMI::getRow("SELECT current_region FROM player WHERE id = ?", array($this->playerId));

        /*
          $char = array(
          "pcid" => 0,
          "role" => "batu",
          "damage" => 34,
          "hp" => 238,
          "lifespan" => "May 30 2017 00:00:00",
          "cid" => 1,
          "cname" => "ERP",
          "nickname" => "ERP1"
          );
         */

        $value = array(
            "rid" => intval($row['current_region']), //-- region id
            "guards" => array(
                "slot1" => array(),
                "slot2" => array(),
                "slot3" => array()
            ),
            "ae_v" => 5, //-- energy attack value total energy attack
            "ae_t" => date(clientDateFormat), //-- energi attack timer / last used
            "se_v" => 0,
            "se_t" => date(clientDateFormat),
            "prot_v" => 0,
            "prot_t" => NULL
        );

        file_put_contents($this->filePath, json_encode($value));
        $this->data = $value;
        return $value;
    }

    function fetchData() {
        //-- inisiasi variabel
        $this->data = json_decode(file_get_contents($this->filePath), true);
        //$agdata = $this->data;

        $this->exec_guard();
        $this->exec_ae();
        $this->exec_se();
        $this->exec_protection();

        file_put_contents($this->filePath, json_encode($this->data));

        return $this->data;
    }

    function findMatchOpponents() {
        $player = XMI::getRow("SELECT coins FROM player WHERE id=?", array($this->playerId));
        $ncoin = intval($player['coins']);
        $filterliga = "";

        if ($ncoin >= 0 && $ncoin <= 30) {
            $filterliga = " a.coins <= 30 ";
        }

        if ($ncoin > 30 && $ncoin <= 200) {
            $filterliga = " a.coins > 30 and a.coins <= 200 ";
        }

        if ($ncoin > 200 && $ncoin <= 500) {
            $filterliga = " a.coins > 200 and a.coins <= 500 ";
        }

        if ($ncoin > 500 && $ncoin <= 100) {
            $filterliga = " a.coins > 500 and a.coins <= 1000 ";
        }

        if ($ncoin > 1000) {
            $filterliga = " a.coins > 1000 ";
        }

        $result = false;
        $searching = true;
        $count = 0;
        do {
            $sql = " SELECT a.id "
                    . " FROM player a "
                    . " WHERE $filterliga  and tester = 1 and a.id !=? "
                    . " ORDER BY RAND() LIMIT 10 ";

            $rowsearch = XMI::getRow($sql, array($this->playerId));

            $_argserv = new AttackGuard_Service($rowsearch['id']);
            $opponentsData = $_argserv->fetchData();
            $se_v = intval($opponentsData['se_v']);
            if ($se_v < 5) {
                $result = $opponentsData;
                $searching = false;
            }

            $count++;

            //-- permited doing search
            if ($count === 10) {
                $searching = false;
            }
        } while ($searching);

        return $result;
    }

    function saveGuards($guards) {
        $_guards = (array) $guards;
        $this->data['guards'] = $_guards;

        file_put_contents($this->filePath, json_encode($this->data));
    }

    private function exec_guard() {
        $agdata = $this->data;

        //-- check guards
        $guards = (array) $agdata['guards'];
        $reservedGuardsIds = array();

        //-- reload data guard
        foreach ($guards as $key => $value) {
            if (count($value) && intval($value['pcid']) > 0) {
                $guards[$key] = $this->checkGuard($value['pcid']);
            }

            if (intval($guards[$key]['pcid']) > 0) {
                $reservedGuardsIds[] = intval($guards[$key]['pcid']);
            }
        }

        //-- isi slot guard yang kosong
        foreach ($guards as $key => $value) {
            if (!$guards[$key]) {
                $guards[$key] = $this->recruitDefaultGuard($reservedGuardsIds);
            }

            if (intval($guards[$key]['pcid']) > 0) {
                $reservedGuardsIds[] = intval($guards[$key]['pcid']);
            }
        }
        $agdata['guards'] = $guards;

        $this->data = $agdata;
    }

    private function exec_ae() {
        $now = time();
        $energytime = 7200;
        $agdata = $this->data;

        $tempEnergy = intval($agdata['ae_v']);
        if ($tempEnergy < 5) {
            //-- hitung ulang berapa energy
            $now = time();
            $start = strtotime($agdata['ae_t']);
            $newStartCountdown = $agdata['ae_t'];

            //-- cari berapa banyak energy yg udah bertambah
            $newEnergy = floor(($now - $start) / $energytime);

            //-- tambahkan ke energy sebelumnya
            $totalEnergy = $newEnergy + intval($agdata['ae_v']);
            if ($totalEnergy >= 5) {
                $totalEnergy = 5;
            } else {
                //-- kalkulasikan berapa countdown nya setelah penambahan energy
                $newCountdown = $start + ($newEnergy * $energytime);
                $newStartCountdown = date(clientDateFormat, $newCountdown);
            }

            //-- binding new energy ke object nya
            $agdata['ae_v'] = $totalEnergy;
            $agdata['ae_t'] = $newStartCountdown;
        }

        $this->data = $agdata;
    }

    private function exec_se() {
        $now = time();
        $energytime = 3600;
        $agdata = $this->data;
        $tempEnergy = intval($agdata['se_v']);

        if ($tempEnergy > 0) {
            //-- hitung ulang berapa energy
            $now = time();
            $start = strtotime($agdata['se_t']);
            $newStartCountdown = $agdata['se_t'];

            //-- cari berapa banyak energy yg udah berkurang
            $newEnergy = floor(($now - $start) / $energytime);

            //-- tambahkan ke energy sebelumnya
            $totalEnergy = intval($agdata['ae_v']) - $newEnergy;
            if ($totalEnergy <= 0) {
                $totalEnergy = 0;
            } else {
                //-- kalkulasikan berapa countdown nya setelah pengurangan energy
                $newCountdown = $start + ($newEnergy * $energytime);
                $newStartCountdown = date(clientDateFormat, $newCountdown);
            }

            //-- binding new energy ke object nya
            $agdata['se_v'] = $totalEnergy;
            $agdata['se_t'] = $newStartCountdown;

            $this->data = $agdata;
        }
    }

    private function exec_protection() {
        $agdata = $this->data;
        $now = time();
        $timer = strtotime($agdata['prot_t']);

        if ($now > $timer) {
            $agdata['prot_v'] = 0;
            $agdata['prot_t'] = date(clientDateFormat);
        }
        $this->data = $agdata;
    }

    function checkGuard($pcid) {
        $sql = "SELECT a.id as pcid, a.nickname, b.name as cname, b.role, b.damage, b.hitpoints as hp, a.char_id as cid, a.dead_on, DATE_FORMAT(a.dead_on, '%M %d, %Y %T') as lifespan "
                . " FROM eggcode a INNER JOIN chars b on a.char_id = b.id "
                . " WHERE a.dead_on > NOW() AND a.is_still_alive = 1 AND a.player_id = :pid AND a.stage = :rid AND a.id= :pcid ";
        $params = array(
            'pid' => $this->playerId,
            'rid' => $this->data['rid'],
            'pcid' => $pcid
        );
        $row = XMI::getRow($sql, $params);

        if (count($row) === 0) {
            return NULL;
        } else {
            return $row;
        }
    }

    private function recruitDefaultGuard($reservedIds) {
        $filterReserved = '';

        if (count($reservedIds) > 0) {
            foreach ($reservedIds as $npcid) {
                $filterReserved .= " AND a.id != " . $npcid;
            }
        }

        $sql = "SELECT a.id as pcid, a.nickname, b.name as cname, b.role, b.damage, b.hitpoints as hp, a.char_id as cid, a.dead_on, DATE_FORMAT(a.dead_on, '%M %d, %Y %T') as lifespan "
                . " FROM eggcode a INNER JOIN chars b on a.char_id = b.id "
                . " WHERE a.dead_on > NOW() AND a.is_still_alive = 1 AND a.player_id = :pid AND a.stage = :rid " . $filterReserved
                . " ORDER BY a.dead_on DESC, b.hitpoints DESC "
                . " LIMIT 1";
        $params = array(
            'pid' => $this->playerId,
            'rid' => $this->data['rid']
        );
        $row = XMI::getRow($sql, $params);

        if (count($row) === 0) {
            return NULL;
        } else {
            return $row;
        }
    }

    /*
      private function getDefaultGuards($totalGuards, $reservedIds) {
      $filterReserved = '';

      if (count($reservedIds) > 0) {
      foreach ($reservedIds as $npcid) {
      $filterReserved .= " AND a.id != " . $npcid;
      }
      }
      $sql = "SELECT a.id as pcid, a.nickname, b.name as cname, b.role, b.damage, b.hitpoints as hp, a.char_id as cid, a.dead_on, DATE_FORMAT(a.dead_on, '%M %d, %Y %T') as lifespan "
      . "FROM eggcode a INNER JOIN chars b on a.char_id = b.id "
      . "WHERE a.dead_on > NOW() AND a.is_still_alive = 1 AND a.player_id = :pid AND a.stage = :rid " . $filterReserved
      . "ORDER BY a.dead_on DESC, b.hitpoints "
      . "DESC LIMIT :limit ";
      $params = array(
      'pid' => $this->playerId,
      'rid' => $this->data['rid'],
      'limit' => $totalGuards
      );
      $rows = XMI::getAll($sql, $params);
      return array_values($rows);
      }
     */
}
