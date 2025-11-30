<?php

class RewardController {

    static function fetchRewardData() {
        $output = array();
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $playerId = XMI::identifyRequest();
        $eggcode = $request->params('eggcode');

        $eggcodeObj = XMI::findOne('eggcode', 'code = ? AND player_id = ? ', array(
                    $eggcode,
                    $playerId
        ));

        $charService = new Character_Service($playerId);
        $thisChar = $charService->getChar($eggcodeObj->char_id);

        $reward = new stdClass();
        $reward->imagecharachter = $thisChar->infoImage;
        $reward->nickname = $eggcodeObj->nickname;
        $reward->codechar = $eggcodeObj->code;
        if ($eggcodeObj->eggclass == 'golden') {
            $reward->coinearned = number_format($eggcodeObj->used_by_premium_incubator * XMI::coinPerHatch());
            $reward->totalcoins = number_format(($eggcodeObj->used_by_premium_incubator * XMI::coinPerHatch()) + $eggcodeObj->bc_sc);
        } else {
            $reward->coinearned = '0';
            $reward->totalcoins = number_format($reward->totalcoins + $eggcodeObj->bc_sc);
        }

        $reward->specialitybonus = number_format($eggcodeObj->bc_sc);
        $reward->numberofhatch = number_format($eggcodeObj->used_by_premium_incubator);

        $reward->raritystar = $thisChar->level;
        $reward->raritylevel = $thisChar->type;

        $output = array('Reward' => $reward);
        echo json_encode($output);
    }

    static function getActiveHatcher() {
        $sql = "SELECT username, thatch FROM player ORDER BY thatch DESC LIMIT 5 ";
        $data = XMI::getAll($sql);
        $header = '[{"field":"username","alias":"Player"},{"field":"thatch","alias":"Hatching"}]';

        $month = date('M Y');
        $obj = new stdClass();
        $obj->judul = "The Best Hatcher ($month)";
        $obj->data = array_values($data);
        $obj->header = json_decode($header, true);
        return $obj;
    }

    static function fetchRankingData() {
        $sql = "SELECT DISTINCT A.nama, 
( SELECT Z.judul FROM trophy Z WHERE Z.nama = A.nama ORDER BY tanggal DESC LIMIT 1 ) as xjudul,
( SELECT Z.data FROM trophy Z WHERE Z.nama = A.nama ORDER BY tanggal DESC LIMIT 1 ) as xdata,
( SELECT Z.header FROM trophy Z WHERE Z.nama = A.nama ORDER BY tanggal DESC LIMIT 1 ) as xheader
FROM trophy A 
ORDER BY A.nama ASC";

        $trophydata = XMI::getAll($sql);
        $result = array();

        foreach ($trophydata as $value) {
            if ($value['nama'] == 'trophy-2') {
                continue;
            }

            $obj = new stdClass();
            $obj->judul = $value['xjudul'];
            $obj->data = json_decode($value['xdata'], true);
            $obj->header = json_decode($value['xheader'], true);

            $result[] = $obj;
        }
        $result[] = self::getActiveHatcher();

        unset($trophydata);
        XMI::close();
        echo json_encode($result);
    }

}
