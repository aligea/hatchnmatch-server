<?php

$app = \Slim\Slim::getInstance();

$app->map('/receiver-getfile', function() {
    $app = \Slim\Slim::getInstance();
    $app->response->headers->set('Content-Type', 'text/html');

    /*$array = array(1, 4, 2);
    foreach ($array as $value) {
        // echo $key . ' - ' . $value . '<br>';
        echo $value . '<br>';
    }*/
    $pid = 229;
   $movedata = new Movedata($pid);
   echo $movedata->playerDirPath;
    
})->via('GET', 'POST');
