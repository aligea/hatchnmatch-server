<?php

include_once("config.php");
// Create connection
$conn = mysqli_connect(dbserver, dbuser, dbpassword, dbname) or die(mysqli_error());

// Check connection
if (!$conn) {
    die("Connection failed: " . mysqli_connect_error());
}

if (isset($_POST["egg"]))
	$egg_dicari = $_POST["egg"];
else
	$egg_dicari ="";

/*
if (isset($_POST["page"]))
	$page = $_POST["page"];
else
	$page = 1;
	
$page = $_POST['page'];
    if($page) 
        $start = ($page - 1) * $limit;          
    else
        $start = 0;                 
*/
$tables1 = "";
	
//$sql = "select x.code, x.nickname, datediff(x.dead_on, x.hatched_on), yy.coins, yy.totalhatched from eggcode x INNER JOIN (select y.code,  count(*) totalhatched , count(*)*50 coins from eggcode y group by parent) as yy ON x.code = yy.code where x.code = ". "'$egg_dicari'";
$sql = "SELECT code, nickname, datediff(dead_on,hatched_on) as lifespan,  used_by_premium_incubator as total_hatched, used_by_premium_incubator*50 as coins_earned, eggclass from eggcode WHERE code=". "'$egg_dicari'";
$sql_td = "select hatched_by, code, hatched_on, eggclass from eggcode where parent = ". "'$egg_dicari' order by hatched_on";
//$sql_td = "select hatched_by, code, hatched_on, eggclass from eggcode where parent = ". "'$egg_dicari' order by hatched_on "; (select COUNT(*) from eggcode where parent=". "'$egg_dicari') (select COUNT(*)*50 FROM eggcode WHERE parent=". "'$egg_dicari') 
$hasil = mysqli_query($conn, $sql) ;
$hasil_td = mysqli_query($conn, $sql_td) ;
$array = mysqli_fetch_array($hasil, MYSQLI_ASSOC);

$data = array();
$i = 0;
while ($row = mysqli_fetch_array($hasil_td,MYSQLI_ASSOC))
{
	$data[$i]['no']= $i+1;
	$data[$i]['hatched_by']= $row['hatched_by'];
	$data[$i]['code']= substr($row['code'], 0,5).'***';
	$data[$i]['hatched_on']= $row['hatched_on'];
	$data[$i]['eggclass']= $row['eggclass'];
	$i++;
	
}

if(!$hasil)
	die("query gagal");
	


$json = json_encode($array);

$output = array();
$output['header'] = $array;
$output['body'] = $data;
$output['footer'] = '';
echo json_encode($output);
//echo json_encode($array);
//echo json_encode($array_td);
mysqli_close($conn);
?>
