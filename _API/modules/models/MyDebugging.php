<?php

class MyDebugging {

    static function getfile() {
        $dir = basepath . '/debug';
        if (!is_dir($dir)) {
            mkdir($dir);
        };

        return $filepath = $dir . '/debug_' . date('Y-m-d') . '.txt';
    }

    static function serverLog() {
        $filepath = self::getfile();

        $text = date('Y-m-d H:i:s') . ' | $_SERVER | ' . json_encode($_SERVER);

        if ($_SESSION['mode'] === 'development') {
            $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);
        }
    }

    static function serverRequest() {
        $filepath = self::getfile();

        $text = date('Y-m-d H:i:s') . ' | $_REQUEST | ' . json_encode($_REQUEST);

        if ($_SESSION['mode'] === 'development') {
            $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);
        }
    }

    static function logger($whatever) {
        $filepath = self::getfile();

        $text = date('Y-m-d H:i:s') . ' | Logger | ' . $_SERVER['PHP_SELF'] . ' |' . json_encode($whatever);

        if ($_SESSION['mode'] === 'development') {
            $myfile = file_put_contents($filepath, $text . PHP_EOL, FILE_APPEND);
        }
    }

}
