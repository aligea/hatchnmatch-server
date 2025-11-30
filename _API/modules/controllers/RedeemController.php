<?php

class RedeemController {

    public static function insertRedeem() {
        //$output = array();
        $playerId = XMI::identifyRequest();

        $player = XMI::load('player', $playerId);

        $app = \Slim\Slim::getInstance();

        $request = $app->request();

        $data = $request->post();

        $redeem = new Redeem();
        $item = $redeem->getRedeemItemData($data["itemid"]);

        if (intval($player->coins) < intval($item->price)) {
            return false;
        }

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = intval($player->coins) - intval($item->price);
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = $player->diamonds;
        $blnc->description = 'redeem ' . $item->name;
        $blnc->ctype = 'coin';
        $blnc->cvalue = $item->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //
        
        
        $player->coins -= $item->price;
        if ($data["itemid"] == 7 || $data["itemid"] == 8) {
            $dbname = "redeemmerchandise";
        } else {
            $dbname = "redeemgold";
        }

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);
            $redeem->redeem($data, $dbname, $playerId);

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $PlayerInfo = Player_Model::getPlayerInfo();
        $output = array('PlayerInfo' => $PlayerInfo);

        echo json_encode($output);
    }

    public static function insertRedeemPhone() {
        //$output = array();
        $playerId = XMI::identifyRequest();
        $player = XMI::load('player', $playerId);
        
        $app = \Slim\Slim::getInstance();
        $request = $app->request();
        $data = $request->post();

        $redeem = new Redeem();
        $item = $redeem->getRedeemItemData($data["itemid"]);

        if (intval($player->coins) < intval($item->price)) {
            return false;
        }
        
        //-- inject redeem pulsa hanya bisa 1x sehari saja
        $cekrow = XMI::getRow("SELECT timestamp "
                . " FROM redeemphone "
                . " WHERE player_id=? "
                . " ORDER BY timestamp DESC "
                . " LIMIT 1", array($playerId));
        $now = time();
        $nextbuy = strtotime($cekrow['timestamp']) + 82800;
        if($nextbuy > $now){
            return false;
        }
        

        //-- ## Inject Balance
        $blnc = XMI::dispense('balance');
        $blnc->transon = date(serverDateFormat);
        $blnc->player_id = $player->id;
        $blnc->username = $player->username;
        $blnc->coin_before = $player->coins;
        $blnc->coin_after = intval($player->coins) - intval($item->price);
        $blnc->diamond_before = $player->diamonds;
        $blnc->diamond_after = $player->diamonds;
        $blnc->description = 'redeem ' . $item->name;
        $blnc->ctype = 'coin';
        $blnc->cvalue = $item->price;
        $blnc->cflow = 'minus';
        XMI::store($blnc);
        //-- ##
        //

        $player->coins -= $item->price;

        XMI::begin();
        try {
            //-- save player data
            XMI::store($player);
            $redeem->redeemPhone($data, $playerId);
            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        XMI::close();

        $PlayerInfo = Player_Model::getPlayerInfo();
        $output = array('PlayerInfo' => $PlayerInfo);

        echo json_encode($output);
    }

    public static function getProvider() {
        $data = XMI::getAll('select * from provider');

        echo json_encode($data);
    }

    public static function getReport() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $data = $request->post();

        $redeem = new Redeem();
        $item = $redeem->getRedeemItemData($data["itemid"]);
    }

    public static function getDataPhoneRedeem() {
        $status = 0;
        //$data = XMI::getAll('select code from redeemphone where status = :status',[':status' => '0']);
        $data = XMI::findOne('redeemphone', 'status = ?', array($status));
        echo json_encode($data);
    }

    public static function setStatusPhoneRedeem() {
        $app = \Slim\Slim::getInstance();
        $request = $app->request();

        $post = $request->post();

        XMI::exec('UPDATE redeemphone SET status = 1 where id = :id', array(':id' => $post['id']));
        $data = XMI::load('redeemphone', $post['id']);
        echo json_encode($data);

        /*
          $id = 1;
          XMI::begin();
          try {

          //$data =  XMI::load('redeemphone', $id);
          //$data->status = 0;
          //XMI::store($data);
          //XMI::commit();
          } catch (Exception $e) {
          //XMI::rollback();
          //$app->halt('500', $e->getMessage());
          //$app->stop();
          }
          XMI::close();

          echo json_encode($data); */
    }

}
