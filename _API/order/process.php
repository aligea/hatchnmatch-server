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
$ispost = filter_input(INPUT_POST, 'transid', FILTER_SANITIZE_STRING);

$params['transid'] = filter_input(INPUT_POST, 'transid', FILTER_SANITIZE_STRING);
$params['cust_name'] = filter_input(INPUT_POST, 'cust_name', FILTER_SANITIZE_STRING);
$params['cust_email'] = filter_input(INPUT_POST, 'cust_email', FILTER_SANITIZE_STRING);
$params['cust_mphone'] = filter_input(INPUT_POST, 'cust_mphone', FILTER_SANITIZE_STRING);

$streamdata = Models::sendpostdata(endpoint . '/purchaseorder/update-basket', $params);
$result = json_decode($streamdata);

$formParams = (array) $result->params;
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
        <div class="text-center text-info">Processing...</div>
        <form method="POST" action="<?php echo $result->endpoint ?>" accept-charset="UTF-8" name="form1" id="form1">
            <?php
            foreach ($formParams as $key => $value) {
                echo '<input name="' . $key . '" type="hidden" value="' . $value . '">';
            }
            ?>
        </form>
        <script>
            (function ($w) {
                function onReady() {
                    var frm = $w.document.getElementById('form1');


                    frm.submit();
                }

                $w.document.addEventListener('DOMContentLoaded', onReady);
            })(this);
        </script>        
    </body>
</html>