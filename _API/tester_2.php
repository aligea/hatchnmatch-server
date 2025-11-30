<?php

$app = \Slim\Slim::getInstance();

$app->map('/test', function() {
	$app = \Slim\Slim::getInstance();
	//$app->response->headers->set('Content-Type', 'html');
	$app->response->headers->set('Content-Type', 'text/html');
	//-yakumazen
	//echo Player_Model::getPlayerDirectoryName(438);

	//-amigo
	//echo Player_Model::getPlayerDirectoryName(210);

	//-phytagoras
	//echo Player_Model::getPlayerDirectoryName(197);

	//-andrie
	//echo Player_Model::getPlayerDirectoryName(53);

	//-ximone
	//echo Player_Model::getPlayerDirectoryName(58);

	//-- iphone7
	//echo Player_Model::getPlayerDirectoryName(6).'<br>';

	//$int = 10;
	//echo $int % 10;
	//echo '<br>';

	$receipt = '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';

	$validator = new itunesReceiptValidator(itunesReceiptValidator::PRODUCTION_URL, $receipt);
	$result = $validator->validateReceipt();
	
	var_dump($result);

	die();
	$totalPlayers = 0;
	$path = realpath(BASEPATH . '/..');
	$scan = scandir($path . '/playerdata');
	foreach ($scan as $key => $value) {
		if ($value == '.' || $value == '..') {
			continue;
		}
		$folderpath = $path . '/playerdata/' . $value . '/incubators.data';
		if (is_file($folderpath)) {
			$json = file_get_contents($folderpath);
			$data = json_decode($json);

			foreach ($data as $index => $object) {
				if ($object->id == 2 && intval($object->playerHave) > 0) {
					$codeid = '-';
					$charfile = $path . '/playerdata/' . $value . '/characters.data';
					if (is_file($charfile)) {
						$datafile = file_get_contents($charfile);
						$chardata = json_decode($datafile);
						$char = $chardata[0];
						$codeid = $char->id;
					}

					$row1 = XMI::getRow("select player_id from eggcode where id=?", array($codeid));
					$row2 = XMI::getRow("select id, username from player where id=?", array($row1['player_id']));

					/*$incubatorSvc = new Incubator_Service($row1['player_id']);
					 $incubator = $incubatorSvc->getIncubator(2);
					 $object->playerHave = 1;
					 $incubatorSvc->save($object);*/

					echo $object->id . ' = ' . $object->playerHave . '--; id=' . $row2['id'] . ' ; username=' . $row2['username'] . '<br>';
					break;
				}
			}
		}

	}

	//var_dump($scan);

})->via('GET');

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
		$obj = (object)$value;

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

$app->map('/env', function() {
	var_dump($_SERVER);
})->via('POST', 'GET');
