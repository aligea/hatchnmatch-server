<?php

$app = \Slim\Slim::getInstance();

$app->map('/test', function() {
    $app = \Slim\Slim::getInstance();
    $app->response->headers->set('Content-Type', 'text/html');

    $playerId = 19;
    $regionId = 4;
    //$res = AttackGuard_Controller::fetchAttackGuardData($playerId, $regionId);

    $islandService = new Island_Region($regionId, $playerId);

    $coin = $islandService->getRandomCoin('gold');


    $hnmService = new hnm_Service($playerId);
    echo $coin;

    //var_dump($res);
})->via('GET');

$app->map('/reload-char', function() {
    $app = \Slim\Slim::getInstance();
    $request = $app->request();

    $pid = $request->params('pid');

    $sql = "SELECT * FROM eggcode where is_still_alive = 1 and player_id =?";
    $rows = XMI::getAll($sql, array($pid));

    $charServ = new Character_Service($pid);
    foreach ($rows as $value) {
        $charServ->save($value);
    }

    var_dump($rows);
})->via('GET');

$app->map('/receiver-listfiles', function() {
    $app = \Slim\Slim::getInstance();
    $app->response->headers->set('Content-Type', 'text/html');

    $request = $app->request();
    $pid = $request->params('pid');
    $playerDirPath = Player_Model::getDirectory($pid);

    $scandir = scandir($playerDirPath);
    $listfile = [];
    foreach ($scandir as $filename) {
        if ($filename === '.' || $filename === '..') {
            continue;
        }
        $islog = strtolower(substr($filename, 8, 4));
        if ($islog === '.log') {
            continue;
        }
        if (is_file($playerDirPath . '/' . $filename)) {
            $listfile[] = $filename;
        }
    }
    echo json_encode($listfile);
})->via('GET', 'POST');

/**
 * param : pid, fname
 */
$app->map('/receiver-getfile', function() {
    $app = \Slim\Slim::getInstance();
    $app->response->headers->set('Content-Type', 'text/html');

    $request = $app->request();
    $pid = $request->params('pid');
    $fname = urldecode($request->params('fname'));

    $playerDirPath = Player_Model::getDirectory($pid);
    $filepath = $playerDirPath . '/' . $fname;

    $result = '[]';
    if (is_file($filepath)) {
        $result = file_get_contents($filepath);
    }

    echo $result;
})->via('GET', 'POST');

/*
  $app->map('/test2', function() {
  $app = \Slim\Slim::getInstance();
  //$app->response->headers->set('Content-Type', 'text/html');

  $receipt = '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';
  //$receipt = 'MIISmQYJKoZIhvcNAQcCoIISijCCEoYCAQExCzAJBgUrDgMCGgUAMIICOgYJKoZIhvcNAQcBoIICKwSCAicxggIjMAoCARQCAQEEAgwAMAsCAQ4CAQEEAwIBWjALAgEZAgEBBAMCAQMwDAIBCgIBAQQEFgI0KzAMAgEPAgEBBAQCAicPMA0CAQ0CAQEEBQIDAWC+MA4CAQECAQEEBgIERaLuIDAOAgEJAgEBBAYCBFAyNDcwDgIBCwIBAQQGAgQHD0D4MA4CARACAQEEBgIEMOjiqzAPAgEDAgEBBAcMBTAuMC45MA8CARMCAQEEBwwFMC4wLjkwFAIBAAIBAQQMDApQcm9kdWN0aW9uMBgCAQQCAQIEEH2DuMoQ9UP2YYDR+tP2tFgwHAIBBQIBAQQUODqV8LA4YaqIswn/8FS4Ks9IWf0wHgIBCAIBAQQWFhQyMDE3LTAxLTIyVDA2OjM5OjUzWjAeAgEMAgEBBBYWFDIwMTctMDEtMjJUMDY6Mzk6NTNaMB4CARICAQEEFhYUMjAxNy0wMS0yMVQxMjowNzo0NVowJAIBAgIBAQQcDBpjb20uMTBtdWx0aW5kby5oYXRjaG1hcmtldDBGAgEHAgEBBD6DzL6rrYK4ur/nUyvHFxLFDuyCzyDKk8yTIjYvEwD6B5hLmHIa1cqHmKjo7vWllFe5UHs3xQpL0mEjHusiszBSAgEGAgEBBEour0PJTf2n/XL3QwiJy478RUCHuAKT+idXuI26EKmygpvHXza69wL+tJElBVQsE/klyCVqQ1heL/iWuvNisePSfWRyFPmX+h9Z3aCCDmUwggV8MIIEZKADAgECAggO61eH554JjTANBgkqhkiG9w0BAQUFADCBljELMAkGA1UEBhMCVVMxEzARBgNVBAoMCkFwcGxlIEluYy4xLDAqBgNVBAsMI0FwcGxlIFdvcmxkd2lkZSBEZXZlbG9wZXIgUmVsYXRpb25zMUQwQgYDVQQDDDtBcHBsZSBXb3JsZHdpZGUgRGV2ZWxvcGVyIFJlbGF0aW9ucyBDZXJ0aWZpY2F0aW9uIEF1dGhvcml0eTAeFw0xNTExMTMwMjE1MDlaFw0yMzAyMDcyMTQ4NDdaMIGJMTcwNQYDVQQDDC5NYWMgQXBwIFN0b3JlIGFuZCBpVHVuZXMgU3RvcmUgUmVjZWlwdCBTaWduaW5nMSwwKgYDVQQLDCNBcHBsZSBXb3JsZHdpZGUgRGV2ZWxvcGVyIFJlbGF0aW9uczETMBEGA1UECgwKQXBwbGUgSW5jLjELMAkGA1UEBhMCVVMwggEiMA0GCSqGSIb3DQEBAQUAA4IBDwAwggEKAoIBAQClz4H9JaKBW9aH7SPaMxyO4iPApcQmyz3Gn+xKDVWG/6QC15fKOVRtfX+yVBidxCxScY5ke4LOibpJ1gjltIhxzz9bRi7GxB24A6lYogQ+IXjV27fQjhKNg0xbKmg3k8LyvR7E0qEMSlhSqxLj7d0fmBWQNS3CzBLKjUiB91h4VGvojDE2H0oGDEdU8zeQuLKSiX1fpIVK4cCc4Lqku4KXY/Qrk8H9Pm/KwfU8qY9SGsAlCnYO3v6Z/v/Ca/VbXqxzUUkIVonMQ5DMjoEC0KCXtlyxoWlph5AQaCYmObgdEHOwCl3Fc9DfdjvYLdmIHuPsB8/ijtDT+iZVge/iA0kjAgMBAAGjggHXMIIB0zA/BggrBgEFBQcBAQQzMDEwLwYIKwYBBQUHMAGGI2h0dHA6Ly9vY3NwLmFwcGxlLmNvbS9vY3NwMDMtd3dkcjA0MB0GA1UdDgQWBBSRpJz8xHa3n6CK9E31jzZd7SsEhTAMBgNVHRMBAf8EAjAAMB8GA1UdIwQYMBaAFIgnFwmpthhgi+zruvZHWcVSVKO3MIIBHgYDVR0gBIIBFTCCAREwggENBgoqhkiG92NkBQYBMIH+MIHDBggrBgEFBQcCAjCBtgyBs1JlbGlhbmNlIG9uIHRoaXMgY2VydGlmaWNhdGUgYnkgYW55IHBhcnR5IGFzc3VtZXMgYWNjZXB0YW5jZSBvZiB0aGUgdGhlbiBhcHBsaWNhYmxlIHN0YW5kYXJkIHRlcm1zIGFuZCBjb25kaXRpb25zIG9mIHVzZSwgY2VydGlmaWNhdGUgcG9saWN5IGFuZCBjZXJ0aWZpY2F0aW9uIHByYWN0aWNlIHN0YXRlbWVudHMuMDYGCCsGAQUFBwIBFipodHRwOi8vd3d3LmFwcGxlLmNvbS9jZXJ0aWZpY2F0ZWF1dGhvcml0eS8wDgYDVR0PAQH/BAQDAgeAMBAGCiqGSIb3Y2QGCwEEAgUAMA0GCSqGSIb3DQEBBQUAA4IBAQANphvTLj3jWysHbkKWbNPojEMwgl/gXNGNvr0PvRr8JZLbjIXDgFnf4+LXLgUUrA3btrj+/DUufMutF2uOfx/kd7mxZ5W0E16mGYZ2+FogledjjA9z/Ojtxh+umfhlSFyg4Cg6wBA3LbmgBDkfc7nIBf3y3n8aKipuKwH8oCBc2et9J6Yz+PWY4L5E27FMZ/xuCk/J4gao0pfzp45rUaJahHVl0RYEYuPBX/UIqc9o2ZIAycGMs/iNAGS6WGDAfK+PdcppuVsq1h1obphC9UynNxmbzDscehlD86Ntv0hgBgw2kivs3hi1EdotI9CO/KBpnBcbnoB7OUdFMGEvxxOoMIIEIjCCAwqgAwIBAgIIAd68xDltoBAwDQYJKoZIhvcNAQEFBQAwYjELMAkGA1UEBhMCVVMxEzARBgNVBAoTCkFwcGxlIEluYy4xJjAkBgNVBAsTHUFwcGxlIENlcnRpZmljYXRpb24gQXV0aG9yaXR5MRYwFAYDVQQDEw1BcHBsZSBSb290IENBMB4XDTEzMDIwNzIxNDg0N1oXDTIzMDIwNzIxNDg0N1owgZYxCzAJBgNVBAYTAlVTMRMwEQYDVQQKDApBcHBsZSBJbmMuMSwwKgYDVQQLDCNBcHBsZSBXb3JsZHdpZGUgRGV2ZWxvcGVyIFJlbGF0aW9uczFEMEIGA1UEAww7QXBwbGUgV29ybGR3aWRlIERldmVsb3BlciBSZWxhdGlvbnMgQ2VydGlmaWNhdGlvbiBBdXRob3JpdHkwggEiMA0GCSqGSIb3DQEBAQUAA4IBDwAwggEKAoIBAQDKOFSmy1aqyCQ5SOmM7uxfuH8mkbw0U3rOfGOAYXdkXqUHI7Y5/lAtFVZYcC1+xG7BSoU+L/DehBqhV8mvexj/avoVEkkVCBmsqtsqMu2WY2hSFT2Miuy/axiV4AOsAX2XBWfODoWVN2rtCbauZ81RZJ/GXNG8V25nNYB2NqSHgW44j9grFU57Jdhav06DwY3Sk9UacbVgnJ0zTlX5ElgMhrgWDcHld0WNUEi6Ky3klIXh6MSdxmilsKP8Z35wugJZS3dCkTm59c3hTO/AO0iMpuUhXf1qarunFjVg0uat80YpyejDi+l5wGphZxWy8P3laLxiX27Pmd3vG2P+kmWrAgMBAAGjgaYwgaMwHQYDVR0OBBYEFIgnFwmpthhgi+zruvZHWcVSVKO3MA8GA1UdEwEB/wQFMAMBAf8wHwYDVR0jBBgwFoAUK9BpR5R2Cf70a40uQKb3R01/CF4wLgYDVR0fBCcwJTAjoCGgH4YdaHR0cDovL2NybC5hcHBsZS5jb20vcm9vdC5jcmwwDgYDVR0PAQH/BAQDAgGGMBAGCiqGSIb3Y2QGAgEEAgUAMA0GCSqGSIb3DQEBBQUAA4IBAQBPz+9Zviz1smwvj+4ThzLoBTWobot9yWkMudkXvHcs1Gfi/ZptOllc34MBvbKuKmFysa/Nw0Uwj6ODDc4dR7Txk4qjdJukw5hyhzs+r0ULklS5MruQGFNrCk4QttkdUGwhgAqJTleMa1s8Pab93vcNIx0LSiaHP7qRkkykGRIZbVf1eliHe2iK5IaMSuviSRSqpd1VAKmuu0swruGgsbwpgOYJd+W+NKIByn/c4grmO7i77LpilfMFY0GCzQ87HUyVpNur+cmV6U/kTecmmYHpvPm0KdIBembhLoz2IYrF+Hjhga6/05Cdqa3zr/04GpZnMBxRpVzscYqCtGwPDBUfMIIEuzCCA6OgAwIBAgIBAjANBgkqhkiG9w0BAQUFADBiMQswCQYDVQQGEwJVUzETMBEGA1UEChMKQXBwbGUgSW5jLjEmMCQGA1UECxMdQXBwbGUgQ2VydGlmaWNhdGlvbiBBdXRob3JpdHkxFjAUBgNVBAMTDUFwcGxlIFJvb3QgQ0EwHhcNMDYwNDI1MjE0MDM2WhcNMzUwMjA5MjE0MDM2WjBiMQswCQYDVQQGEwJVUzETMBEGA1UEChMKQXBwbGUgSW5jLjEmMCQGA1UECxMdQXBwbGUgQ2VydGlmaWNhdGlvbiBBdXRob3JpdHkxFjAUBgNVBAMTDUFwcGxlIFJvb3QgQ0EwggEiMA0GCSqGSIb3DQEBAQUAA4IBDwAwggEKAoIBAQDkkakJH5HbHkdQ6wXtXnmELes2oldMVeyLGYne+Uts9QerIjAC6Bg++FAJ039BqJj50cpmnCRrEdCju+QbKsMflZ56DKRHi1vUFjczy8QPTc4UadHJGXL1XQ7Vf1+b8iUDulWPTV0N8WQ1IxVLFVkds5T39pyez1C6wVhQZ48ItCD3y6wsIG9wtj8BMIy3Q88PnT3zK0koGsj+zrW5DtleHNbLPbU6rfQPDgCSC7EhFi501TwN22IWq6NxkkdTVcGvL0Gz+PvjcM3mo0xFfh9Ma1CWQYnEdGILEINBhzOKgbEwWOxaBDKMaLOPHd5lc/9nXmW8Sdh2nzMUZaF3lMktAgMBAAGjggF6MIIBdjAOBgNVHQ8BAf8EBAMCAQYwDwYDVR0TAQH/BAUwAwEB/zAdBgNVHQ4EFgQUK9BpR5R2Cf70a40uQKb3R01/CF4wHwYDVR0jBBgwFoAUK9BpR5R2Cf70a40uQKb3R01/CF4wggERBgNVHSAEggEIMIIBBDCCAQAGCSqGSIb3Y2QFATCB8jAqBggrBgEFBQcCARYeaHR0cHM6Ly93d3cuYXBwbGUuY29tL2FwcGxlY2EvMIHDBggrBgEFBQcCAjCBthqBs1JlbGlhbmNlIG9uIHRoaXMgY2VydGlmaWNhdGUgYnkgYW55IHBhcnR5IGFzc3VtZXMgYWNjZXB0YW5jZSBvZiB0aGUgdGhlbiBhcHBsaWNhYmxlIHN0YW5kYXJkIHRlcm1zIGFuZCBjb25kaXRpb25zIG9mIHVzZSwgY2VydGlmaWNhdGUgcG9saWN5IGFuZCBjZXJ0aWZpY2F0aW9uIHByYWN0aWNlIHN0YXRlbWVudHMuMA0GCSqGSIb3DQEBBQUAA4IBAQBcNplMLXi37Yyb3PN3m/J20ncwT8EfhYOFG5k9RzfyqZtAjizUsZAS2L70c5vu0mQPy3lPNNiiPvl4/2vIB+x9OYOLUyDTOMSxv5pPCmv/K/xZpwUJfBdAVhEedNO3iyM7R6PVbyTi69G3cN8PReEnyvFteO3ntRcXqNx+IjXKJdXZD9Zr1KIkIxH3oayPc4FgxhtbCS+SsvhESPBgOJ4V9T0mZyCKM2r3DYLP3uujL/lTaltkwGMzd/c6ByxW69oPIQ7aunMZT7XZNn/Bh1XZp5m5MkL72NVxnn6hUrcbvZNCJBIqxw8dtk2cXmPIS4AXUKqK1drk/NAJBzewdXUhMYIByzCCAccCAQEwgaMwgZYxCzAJBgNVBAYTAlVTMRMwEQYDVQQKDApBcHBsZSBJbmMuMSwwKgYDVQQLDCNBcHBsZSBXb3JsZHdpZGUgRGV2ZWxvcGVyIFJlbGF0aW9uczFEMEIGA1UEAww7QXBwbGUgV29ybGR3aWRlIERldmVsb3BlciBSZWxhdGlvbnMgQ2VydGlmaWNhdGlvbiBBdXRob3JpdHkCCA7rV4fnngmNMAkGBSsOAwIaBQAwDQYJKoZIhvcNAQEBBQAEggEAEXHUq4ZntMtBjozy4wg7+4EkSE6PzsV3rC2Jv9c7DyEgwuMW5w0C7dZWpSaNVPshPdyAkA9K/GG/QgBTgkrZYihySlFcgJ0hVE/5OTIpEbCuruvIgI2XjnBDhGKAY1hq5K23v1vl98oKptNoHBR110sb3MJ/eGn/+CN7kYlJwTgTCZOGcVe/zntTSt2UuWSSF1nvuNlYMONen4eKeYiDjbvd4ETMNBZrhXQ+LxMgavkibok79x6lCuFUptnbSB4PES4K/Fxkf8/m0ccalukBMzCEwSYcMMSAD+lKGPkojn1h6DgrmCg4S7xnslpDMkYT6rqIiXwK6dLl1c5iIeNhRg==';
  $validator = new itunesReceiptValidator(itunesReceiptValidator::PRODUCTION_URL, $receipt);
  $result = $validator->validateReceipt();

  $purchased = $result->in_app[0];
  $purchased->transaction_id;

  if (count($result->in_app) <= 0) {

  }
  var_dump($result);
  })->via('GET');
 */
$app->map('/code-list', function() {
    $app = \Slim\Slim::getInstance();
    //$app->response->headers->set('Content-Type', 'html');
    $app->response->headers->set('Content-Type', 'text/html');

    $now = date(serverDateFormat);

    $total = array(
        'golden' => 0,
        'silver' => 0
    );

    $sql = "SELECT A.code, A.dead_on, A.player_id,A.parent, A.eggclass, A.used_by_premium_incubator, A.eggclass,
		B.username, (SELECT X.username
			FROM eggcode Z LEFT JOIN player X ON Z.player_id = X.id
			WHERE Z.code = A.parent 
			LIMIT 1) AS parent_owner
	FROM eggcode A INNER JOIN player B ON A.player_id = B.id
	WHERE A.is_still_alive = 1 AND A.dead_on > '$now'
	ORDER BY A.dead_on ASC
";
    $data = XMI::getAll($sql);

    $tbody = "";
    $no = 1;
    foreach ($data as $key => $value) {
        $obj = (object) $value;

        $color = 'none';
        if ($obj->eggclass == 'golden') {
            $color = '#FEBB2F';
        }
        $tbody .= "<tr style='background-color:$color;' class='$obj->eggclass'>
			<td>$no</td>
			<td>$obj->code</td>
			<td>$obj->username</td>
			<td>$obj->parent</td>
			<td>$obj->parent_owner</td>
			<td>$obj->dead_on</td>
			<td>$obj->used_by_premium_incubator</td>
			<td>$obj->player_id</td>
		</tr>";
        $no++;
        $total[$obj->eggclass] = intval($total[$obj->eggclass]) + 1;
    }
    $header = "Total golden = " . $total['golden'] . " ; total silver =  " . $total['silver'];
    $table = "<table cellspacing='2' cellpadding='2' style='border:1px solid #000;'>
		<thead>
			<tr>
				<th>No.</th>
				<th>Char Code</th>
				<th>Username</th>
				<th>Parent</th>
				<th>Parent Owner</th>
				<th>Expired</th>
				<th>Hatched by premium</th>
				<th>PlayerId</th>
			</tr>
		</thead>
		
		<tbody>
		$tbody
		</tbody>
	</table>";

    echo $header . '<br>' . $table;
})->via('POST', 'GET');

$app->map('/testemail', function() {
    echo XMI::SendMail('10multindo@gmail.com', 'Testing my robot Email ' . time(), '<h1>Testing konfigurasi Email otomatis</h1><br> <p>ALi</p>');
})->via('POST', 'GET');

$app->map('/test-player', function() {
    $app = \Slim\Slim::getInstance();
    $app->response->headers->set('Content-Type', 'text/html');
    $request = $app->request();

    $pid = $request->params('pid');

    echo Player_Model::getPlayerDirectoryName($pid);
})->via('POST', 'GET');
