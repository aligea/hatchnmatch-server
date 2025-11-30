<?php

class ShopValidation {

    function inputPurchasedDiamond($playerid, $productid, $type, $orderid, $receipt = null) {
        date_default_timezone_set('Asia/Jakarta');

        $row = XMI::getRow("SELECT * FROM diamondpurchased WHERE player_id = ? AND order_id = ? AND product_id = ?", array(
                    $playerid,
                    $orderid,
                    $productid
        ));

        if ($row == null) {
            $data = XMI::dispense('diamondpurchased');
            $data->player_id = $playerid;
            $data->product_id = $productid;
            $data->type = $type;
            $data->order_id = $orderid;
            $data->transon = date("Y-m-d H:i:s");
            $data->receipt = $receipt;

            $insertId = XMI::store($data);

            if ($insertId > 0) {
                return true;
            } else {
                return false;
            }

            return true;
        }

        return false;
    }

}

?>