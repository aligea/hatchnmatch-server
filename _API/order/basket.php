<?php
include_once 'config.php';
include_once 'libraries/global_functions.php';

$ispost = filter_input(INPUT_POST, 'sessid', FILTER_SANITIZE_STRING);
if ($ispost != '') {
    $params = array();
    $params['sessid'] = filter_input(INPUT_POST, 'sessid', FILTER_SANITIZE_STRING);
    $params['client_ip'] = filter_input(INPUT_POST, 'client_ip', FILTER_SANITIZE_STRING);
    $params['sku'] = filter_input(INPUT_POST, 'sku', FILTER_SANITIZE_STRING);
    $params['paymentmethod'] = filter_input(INPUT_POST, 'paymentmethod', FILTER_SANITIZE_STRING);

    // {"id":"1","transdate":"2017-05-08 22:10:52","player_id":"19","product_sku":"1","sessid":"1e91709e7aa628fd01edc9064b741f48","status":0,"paymentchannel":"15","client_ip":"127.0.0.1"}
    $result = Models::sendpostdata(endpoint . '/purchaseorder/add', $params);
    $basket = json_decode($result);
   
    $newlocation = baseurl . '/checkout.php?basket=' . $basket->sessid;

    //die($newlocation);

    header("Expires: Mon, 26 Jul 1997 05:00:00 GMT");
    header("Last-Modified: " . gmdate("D, d M Y H:i:s") . " GMT");
    header("Cache-Control: no-store, no-cache, must-revalidate");
    header("Cache-Control: post-check=0, pre-check=0", false);
    header("Pragma: no-cache");

    header("Location: $newlocation");
    exit;
}

$productdata = json_decode($_SESSION['products']);
if (!$productdata) {
    $streamdata = Models::streamdata(endpoint . '/data/shop-products');
    $_SESSION['products'] = $streamdata;
    unset($streamdata);
    $productdata = json_decode($_SESSION['products']);
}

$playerId = 19;

//-- ip sandbox url ini 103.10.129.16
$endpointDoku = 'http://staging.doku.com/Suite/Receive';


$options = '';
$selectedId = rand(1, 8);
foreach ($productdata as $product) {
    $selected = '';
    if ($product->id == $selectedId) {
        $selected = 'selected="selected"';
    }
    $options .= '<option value="'.$product->sku.'" ' . $selected . '>' . $product->name . ' - Rp. ' . number_format($product->price) . ' (' . $product->sku . ')</option>';
}

$client_ip = filter_input(INPUT_SERVER, 'REMOTE_ADDR', FILTER_SANITIZE_STRING);

$endpoint_url = endpoint . '/purchaseorder/test-account';

$streamfile = Models::streamdata($endpoint_url);
$testaccount = json_decode($streamfile);


$sessid = $testaccount->id . '-' . $testaccount->sessid;
?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->


        <link href="assets/bootstrap/dist/css/bootstrap.min.css" type="text/css" rel="stylesheet" />

        <title>Hactch Market - Test Add Item to Basket</title>
    </head>

    <body>
        <section class="container" style="max-width: 414px;">
            <div class="text-center text-info" id="submitinfo" style="display: none;">Processing ...</div>
            <form class="form-horizontal" method="post" id="form1" onsubmit="return false;">
                <input type="hidden" name="sessid" value="<?php echo $sessid ?>" />
                <input type="hidden" name="client_ip" value="<?php echo $client_ip ?>" />

                <div class="form-group">
                    <label class="control-label col-sm-2" for="username">Test account:</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="username" value="<?php echo $testaccount->username; ?>" disabled="disabled">
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-sm-2" for="sku">Product SKU:</label>
                    <div class="col-sm-10">
                        <select id="sku" name="sku" class="form-control">

                            <?php echo $options ?>

                        </select>
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-sm-2" for="paymentmethod">Payment Channel:</label>
                    <div class="col-sm-10">
                        <select id="paymentmethod" name="paymentmethod" class="form-control">
                            <option value="15">Visa/Master Card</option>
                            <option value="07">Transfer Bank</option>
                            <option value="14">Alfa Group</option>
                            <option value="04">DOKU Wallet</option>
                            <option value="02">Mandiri Clickpay</option>
                        </select>
                    </div>
                </div>

                <div class="form-group"> 
                    <div class="col-sm-offset-2 col-sm-10">
                        <button type="submit" class="btn btn-default">Purchase</button>
                    </div>
                </div>
            </form>
        </section>

        <script>
            (function ($w) {
                function onReady() {
                    var frm = $w.document.getElementById('form1');

                    function onSubmit() {
                        $w.document.getElementById('submitinfo').style.display = 'block';
                        frm.style.display = 'none';
                        frm.submit();
                    }

                    frm.addEventListener('submit', onSubmit);
                }

                $w.document.addEventListener('DOMContentLoaded', onReady);
            })(this);
        </script>        
    </body>
</html>



