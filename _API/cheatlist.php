<?php

$url = 'https://10multi.azurewebsites.net/_dev/API/index.php/code-list';

$response = file_get_contents($url);
?>

<html>
	<head>
		<title>Hatch Market</title>
		<style>
			body {
				font-family: "Trebuchet MS";
			}
			table {
				text-transform: uppercase;
				border-collapse: collapse;
			}
			table, th, td {
				border: 1px solid black;
			}
			th {
				background-color: #4CAF50;
				color: white;
			}
			th, td {
				padding: 10px;
				text-align: left;
			}
			tr {
				background-color: none !important;
			}
			tr:hover {
				background-color: #f5f5f5
			}
		</style>
	</head>
	<body>
		<?php echo $response; ?>
	</body>
</html>