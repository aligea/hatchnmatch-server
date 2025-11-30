<?php

/*
 * To change this license header, choose License Headers in Project Properties.
 * To change this template file, choose Tools | Templates
 * and open the template in the editor.
 */

/**
 * Description of Movedata
 *
 * @author ali
 */
class Movedata {

    //put your code here
    var $playerId = 0;
    var $playerDirName = '';
    var $playerDirPath = '';

    function __construct($playerId = null) {
        if ($playerId) {
            $this->playerId = $playerId;
        } else {
            $this->playerId = XMI::identifyRequest();
        }

        //-- bikin directory
        $this->initDirectory();
    }

    function initDirectory() {
        $rootPath = realpath(BASEPATH . '/..');
        $directoryPath = $rootPath . '/playerdata/';
        $this->playerDirName = Player_Model::getPlayerDirectoryName($this->playerId);
        $this->playerDirPath = $directoryPath . $this->playerDirName;

        //-- create folder playerdata 
        if (!is_dir($directoryPath)) {
            mkdir($directoryPath);
        }

        if (!is_dir($this->playerDirPath)) {
            mkdir($this->playerDirPath);
        }
    }

    function transferData() {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, "http://10multi.azurewebsites.net/_dev/API/index.php/receiver-listfiles");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "");

        // in real life you should use something like:
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array('pid' => $this->playerId)));

        // receive server response ...
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $server_output = curl_exec($ch);

        curl_close($ch);

        $listfile = json_decode($server_output, true);
        foreach ($listfile as $filename) {
            $this->getData($filename);
        }

        //-- update
        $this->updateTransitionStatus();
    }

    function updateTransitionStatus() {
        $sql = "UPDATE player SET trs=1 WHERE id=?";
        XMI::exec($sql, array($this->playerId));
    }

    function getData($fname) {
        $ch = curl_init();

        curl_setopt($ch, CURLOPT_URL, "http://10multi.azurewebsites.net/_dev/API/index.php/receiver-getfile");
        curl_setopt($ch, CURLOPT_POST, 1);
        curl_setopt($ch, CURLOPT_POSTFIELDS, "");

        // in real life you should use something like:
        curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query(array('pid' => $this->playerId, 'fname' => $fname)));

        // receive server response ...
        curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);

        $server_output = curl_exec($ch);

        curl_close($ch);

        $filepath = $this->playerDirPath . '/' . $fname;

        file_put_contents($filepath, $server_output);
    }

}
