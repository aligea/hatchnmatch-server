<?php
include_once 'config.php';
include_once 'libraries/global_functions.php';

/**
 * todo :
 * - ambil param get request
 * - validasi basket apakah ada di db 
 * - validasi transdate gak boleh lebih dari 1 jam
 * - validasi status basket apakah sudah selesai di proses
 * - validasi client_ip apakah sama ketika akses di domain web dengan yg di db
 */


$streamdata = Models::streamdata(endpoint . '/data/shop-products');
$productdata = json_decode($streamdata);
unset($streamdata);

$basketSess = filter_input(INPUT_GET, 'basket', FILTER_SANITIZE_STRING);

?>
<!DOCTYPE html>
<html lang="en">
    <head>
        <meta charset="utf-8">
        <meta http-equiv="X-UA-Compatible" content="IE=edge">
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <!-- The above 3 meta tags *must* come first in the head; any other head content must come *after* these tags -->

        <title>Purchasing Diamond - Hatch Market</title>

        <link rel="image_src" href="<?php echo baseurlroot ?>/img/favicon.png" />
        <link rel="icon" type="image/png" href="<?php echo baseurlroot ?>/img/favicon.png" />
        <link rel='shortcut icon' type='image/vnd.microsoft.icon' href='<?php echo baseurlroot ?>/img/favicon.png'/>
        <link rel="icon" href='<?php echo baseurlroot ?>/img/favicon.png' type="image/x-icon" />
        <link rel="shortcut icon" href='<?php echo baseurlroot ?>/img/favicon.png' type="image/x-icon" />

        <link href="assets/bootstrap/dist/css/bootstrap.min.css" type="text/css" rel="stylesheet" />

        
    </head>

    <body>
        <section class="container">
            <div class="text-center text-info" id="submitinfo" style="display: none;">Processing ...</div>
            <form class="form-horizontal" method="post" id="form1" onsubmit="return false;">
             
                <input type="hidden" name="PAYMENTCHANNEL" value="15">	
                <input type="text" class="form-control" value="4312" id="MALLID" name="MALLID" placeholder="">
                <input type="text" class="form-control" value="3yRHhd2Z9vH6" id="SHAREDKEY" name="SHAREDKEY" placeholder="">
                <input type="text" class="form-control" value="Item 1,70000.00,1,70000.00;Service Charge,5000.00,1,5000.00;" id="BASKET" name="BASKET" placeholder="">
<input type="text" class="form-control" value="NA" id="CHAINMERCHANT" name="CHAINMERCHANT" placeholder="">
<input type="text" class="form-control" value="360" id="CURRENCY" name="CURRENCY" placeholder="">
<input type="text" class="form-control" value="360" id="PURCHASECURRENCY" name="PURCHASECURRENCY" placeholder="">
<input type="text" class="form-control" value="75000.00" id="AMOUNT" name="AMOUNT" placeholder="">
<input type="text" class="form-control" value="75000.00" id="PURCHASEAMOUNT" name="PURCHASEAMOUNT" placeholder="">
<input type="text" class="form-control" value="abcde12345" id="TRANSIDMERCHANT" name="TRANSIDMERCHANT" placeholder="">
<input type="text" class="form-control" value="234asdf234" id="WORDS" name="WORDS" placeholder="">
<input type="text" class="form-control" value="234asdf234" id="WORDS_RAW" name="WORDS_RAW" placeholder="">
<input type="text" class="form-control" value="20141010000000" id="REQUESTDATETIME" name="REQUESTDATETIME" placeholder="">
<input type="text" class="form-control" value="234asdf234" id="SESSIONID" name="SESSIONID" placeholder="">
<input type="text" class="form-control" value="riza@nsiapay.com" id="EMAIL" name="EMAIL" placeholder="">


                <div class="form-group">
                    <label class="control-label col-sm-2" for="username">Test account :</label>
                    <div class="col-sm-10">
                        <input type="text" class="form-control" id="username" value="<?php echo $testaccount->username; ?>" disabled="disabled">
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-sm-2" for="sku">Product SKU :</label>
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
                            <option value="4">DOKU Wallet</option>
                            <option value="15">Visa/Master Card</option>
                            <option value="2">Mandiri Clickpay</option>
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