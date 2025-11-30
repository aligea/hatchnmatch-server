<?php

class Redeem {

    var $masterdata = array();
    private $status = 0;

    function __construct() {
        $this->loadMasterData();
        //$player = XMI::load('player', $eggCode->player_id);
    }

    function loadMasterData() {
        //-- fetch master data of characters
        $jsonFile = file_get_contents(BASEPATH . '/masterdata/redeemmaster.json');
        $arr = json_decode($jsonFile);
        $this->masterdata = $arr;
    }

    function getRedeemItemData($id) {
        foreach ($this->masterdata as $key => $value) {
            if ($value->id == $id) {
                return $value;
            }
        }
        return false;
    }

    function inputData($data) {
        //$datetime = new DateTime('NOW', new DateTimeZone('America/Los_Angeles'));
        //$datetime->format('Y-m-d H:i:s');
        date_default_timezone_set('Asia/Jakarta');
        $redeem = $data;
        $redeem["transOn"] = date("Y-m-d H:i:s");
        return $redeem;
    }

    function ___redeemPhone($param) {
        $pin = 1234;
        $newparam = self::inputdata($param);
        $data = XMI::dispense('redeemphone');
        $data->phone = $newparam["phone"];
        $data->providerid = $newparam["provider"];
        $symbol = XMI::getAll('select code from provider where id = :id', array(':id' => $newparam["provider"]));

        $data->itemid = $newparam["itemid"];
        $data->transon = $newparam["transOn"];
        $data->status = $this->status;
        if ($newparam["itemid"] == 4) {
            $amount = 10;
        }
        if ($newparam["itemid"] == 5) {
            $amount = 50;
        }
        if ($newparam["itemid"] == 6) {
            $amount = 100;
        }

        $data->code = $symbol[0]['code'] . $amount . '.' . $newparam["phone"] . '.' . $pin;

        XMI::store($data);
        //$message = $data["phone"] . "#" . $amount . "#" . $pin;
        //self::telegramSendMessage($message);
    }
	
    function redeemPhone($param,$playerId) {
        $pin = 1130;
        $newparam = self::inputdata($param);
        $data = XMI::dispense('redeemphone');
        $data->player_id = $playerId;
        $data->phone = $newparam["phone"];
        $data->providerid = $newparam["provider"];
        $symbol = XMI::getAll('select code from provider where id = :id', array(':id' => $newparam["provider"]));

        $data->itemid = $newparam["itemid"];
        $data->transon = $newparam["transOn"];
        $data->status = $this->status;
        if ($newparam["itemid"] == 4) {
            $amount = 10;
        }
        if ($newparam["itemid"] == 5) {
            $amount = 50;
        }
        if ($newparam["itemid"] == 6) {
            $amount = 100;
        }

        $data->code = $symbol[0]['code'] . $amount . '.' . $newparam["phone"] . '.' . $pin;

        XMI::store($data);
        //$message = $data["phone"] . "#" . $amount . "#" . $pin;
        //self::telegramSendMessage($message);
    }

    function redeem($param, $db, $playerId) {
        $newparam = self::inputdata($param);
        $data = XMI::dispense($db);
        $data->player_id = $playerId;
        $data->fullname = $newparam["name"];
        $data->email = $newparam["email"];
        $data->phone = $newparam["phone"];
        $data->address = $newparam["address"];
		$data->country = $newparam["country"];
        $data->state = $newparam["state"];
        $data->city = $newparam["city"];
        $data->zipcode = $newparam["zip"];
        $data->itemid = $newparam["itemid"];
        $data->transon = $newparam["transOn"];
        $data->status = $this->status;
        XMI::store($data);
        
        $item = self::getRedeemItemData($data->itemid);
        
        $message = file_get_contents(BASEPATH ."/modules/models/redeemmessage.html");
        $message = str_replace('@item', $item->name, $message);
        $message = str_replace('@transon', $data->transon, $message);
        $message = str_replace('@nama', $data->fullname, $message);
        $message = str_replace('@email', $data->email, $message);
        $message = str_replace('@telepon',$data->phone, $message);
        $message = str_replace('@alamat', $data->address, $message);
        $message = str_replace('@prov', $data->state, $message);
        $message = str_replace('@kota', $data->city, $message);
        $message = str_replace('@pos', $data->zipcode, $message);
        $to = $data->email;
        $subject = "Hatcher Redeem Data " . date(serverDateFormat);
        XMI::SendMail($to, $subject, $message);
		XMI::SendMail('10multindo@gmail.com', $subject, $message);
    }

    /*function telegramSendMessage($message) {
        $botToken = "296870275:AAHuiFYNVUpJNgSNW9u8NgczsnmaNgc2G5c";
        $url = "https://api.telegram.org/bot" . $botToken;

        $chatId = 272011269;  //Receiver Chat Id 
        //274314546
        $params = array('chat_id' => $chatId, 'text' => $message);
        $ch = curl_init($url . '/sendMessage');
        curl_setopt($ch, CURLOPT_HEADER, false);
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, 1);
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, ($params));
        curl_setopt($ch, CURLOPT_SSL_VERIFYPEER, false);
        $result = curl_exec($ch);
        curl_close($ch);
    }*/

}

?>
