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
$basketSess = filter_input(INPUT_GET, 'basket', FILTER_SANITIZE_STRING);
$streamdata = Models::sendpostdata(endpoint . '/purchaseorder/basket', array('basket' => $basketSess));
$result = json_decode($streamdata);

$basketData = $result->basket;
$player = $result->player;
$account = $result->account;

//var_dump($streamdata);

//-- validasi harus ada basket session
if ((string) $basketSess === "" || !$result) {
    die('Invalid transaction -1');
}

//-- validasi transdate gak boleh lebih dari 1 jam
$transdate = strtotime($basketData->transdate) + 3600;
$now = time();
if ($transdate < $now) {
    die('Invalid transaction -2');
}

//-- validasi status basket apakah sudah selesai di proses
if (intval($basketData->status) === 1) {
    die('Invalid transaction -3');
}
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
        <div id="submitinfo" class="text-center text-info" style="display: none;">Submitting...</div>
        <section class="container" style="max-width: 414px;" id="content">
            <!--
            <div>
                <div class="text-info text-center">Your Hatch Market Account</div>
                <div class="row">
                    <div class="col-xs-4">Username : <br> <?php echo $player->username ?></div>
                    <div class="col-xs-4">Diamonds : <br> <?php echo $player->diamonds ?></div>
                    <div class="col-xs-4">Coins : <br> <?php echo $player->coins ?></div>
                </div>
            </div>
            -->
            <div class="panel panel-default">
                <!-- Default panel contents -->
                <div class="panel-heading">Invoice No : <?php echo $basketData->transid ?></div>

                <div class="panel-body">

                    <table class="table table-condensed">
                        <tbody>
                            <tr>
                                <td>
                                    <?php echo $basketData->product_name; ?>
                                </td>
                                <td class="text-right"><?php echo number_format($basketData->subtotal) ?></td>
                            </tr>
                            <tr>
                                <td>Service Charge</td>
                                <td class="text-right"><?php echo number_format($basketData->service_charge) ?></td>
                            </tr>
                        </tbody>
                        <tfoot>
                            <tr style="font-weight: bolder;">
                                <td  class="text-right">Total</td>
                                <td class="text-right">IDR <?php echo number_format($basketData->grandtotal) ?></td>
                            </tr>
                        </tfoot>
                    </table>

                </div>
                
                <div class="panel-footer">
                    <span class="text-info">This package contains <?php echo $basketData->dvalue; ?> Hatch Market Diamonds.</span>
                </div>               
            </div>


            <div class="page-header">
                <h4>Please fill this form to continue</h4>
            </div>

            <form class="form-horizontal" method="post" id="form1" onsubmit="return false;" >
                <input type="hidden" name="transid" value="<?php echo $basketData->transid ?>">

                <div class="form-group">
                    <label class="control-label col-sm-4" for="cust_name">Name</label>
                    <div class="col-sm-8">
                        <input type="text" class="form-control" id="cust_name" name="cust_name" placeholder=""
                               value="<?php echo $account->name; ?>"
                               required  />
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-sm-4" for="cust_email">Email</label>
                    <div class="col-sm-8">
                        <input type="email" class="form-control" id="cust_email" name="cust_email" placeholder="" 
                               value="<?php echo $account->email; ?>"
                               required />
                    </div>
                </div>

                <div class="form-group">
                    <label class="control-label col-sm-4" for="cust_mphone">Mobile Phone</label>
                    <div class="col-sm-8">
                        <input type="text" class="form-control" id="cust_mphone" name="cust_mphone" placeholder="" 
                               value="<?php echo $account->phone; ?>"
                               required>
                    </div>
                </div>

                <div class="form-group"> 
                    <div class="col-sm-offset-4 col-sm-8">
                        <button type="submit" class="btn btn-primary">Submit to payment</button>
                    </div>
                </div>

            </form>

            <div>
                <ul>
                    <li>Diamonds will be added automatically in your account, after payment success.</li>
                    <li>If you not get your diamond within 1 hour, please call us (+62) 61 4524102 or send email to support@10multi.id</li>
                </ul>
            </div>

            <hr />
            <footer class="text-center">
                &copy;2017 PT. Sepuluh Multimedia Indonesia 
                <br>
                All Right Reserved
            </footer>
        </section>

        <script>
            (function ($w) {
                var frm = $w.document.getElementById('form1');
                var tName = $w.document.getElementById('cust_name');
                var tEmail = $w.document.getElementById('cust_email');
                var tPhone = $w.document.getElementById('cust_mphone');

                function validate() {
                    if (tName.value.toString() === '' ||
                            tName.value.toString().length < 3) {
                        return false;
                    }

                    if (tEmail.value.toString() === '') {
                        return false;
                    }

                    if (tPhone.value.toString() === '') {
                        return false;
                    }
                    return true;
                }

                function onSubmit() {
                    var isFormEligible = validate();
                    if (!isFormEligible) {
                        return;
                    }
                    $w.document.getElementById('submitinfo').style.display = 'block';
                    $w.document.getElementById('content').style.display = 'none';

                    frm.setAttribute('action', 'process.php');
                    frm.submit();
                }

                function onReady() {

                    frm.addEventListener('submit', onSubmit);
                }

                $w.document.addEventListener('DOMContentLoaded', onReady);
            })(this);
        </script>        
    </body>
</html>