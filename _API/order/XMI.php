<?php

/**
 * This is the core of this app
 * Included global function and variables
 *
 * @see class R of RedBeanPhp Documentation
 *
 *
 * @author abg (Ali Bangun Gea) - @banditcoding
 *
 */
class XMI extends R {

    public static $key = 'hm2016';

    /**
     * @return string key of this core app. Use this to encrypt several data.
     * -abg
     */
    public static function key() {
        return self::$key;
    }

    /**
     * @return integer returns value of coin that player get after the code hatch by other
     * -abg
     */
    static function coinPerHatch() {
        return 50;
    }

    /**
     * Use this only if db sql connection closed, then you want to reconect again.
     * -abg
     */
    public static function dbsetup($database) {
        $databaseType = strtolower($database);
        //SET @@global.sql_mode= '';
        $dbhost = dbserver;
        $dbname = dbname;
        $dbuser = dbuser;
        $dbpassword = dbpassword;

        R::setup("mysql:host=$dbhost;dbname=$dbname", "$dbuser", "$dbpassword");

        XMI::ext('dispense', function($type) {
            return R::getRedBean()->dispense($type);
        });
        XMI::ext('find', function($type) {
            return R::getRedBean()->find($type);
        });
        XMI::ext('load', function($type, $id) {
            return R::getRedBean()->load($type, $id);
        });

        //R::setStrictTyping(false);
        R::freeze(TRUE);

        R::debug(false);

        //Recommended as of version 4.2
        R::setAutoResolve(TRUE);

        //return self;
    }

    /**
     * @Return current server time in milisecond, this usually used for client side (JavaScript)
     * -abg
     */
    public static function getNowInMilisecond() {
        $milliseconds = round(microtime(true) * 1000);
        return $milliseconds * 1000;
    }

    /**
     * Use this to sending email from server, the email account already setup for you.
     *
     * @see PHPMailer class
     *
     * -abg
     */
    public static function SendMail($to, $subject, $message) {
        //Create a new PHPMailer instance
        $mail = new PHPMailer;
        //Tell PHPMailer to use SMTP
        $mail->isSMTP();
        //Enable SMTP debugging
        // 0 = off (for production use)
        // 1 = client messages
        // 2 = client and server messages
        $mail->SMTPDebug = 0;
        //Ask for HTML-friendly debug output
        $mail->Debugoutput = 'html';
        //Set the hostname of the mail server
        $mail->Host = 'smtp.gmail.com';
        // use
        // $mail->Host = gethostbyname('smtp.gmail.com');
        // if your network does not support SMTP over IPv6
        //Set the SMTP port number - 587 for authenticated TLS, a.k.a. RFC4409 SMTP submission
        $mail->Port = 587;
        //Set the encryption system to use - ssl (deprecated) or tls
        $mail->SMTPSecure = 'tls';
        //Whether to use SMTP authentication
        $mail->SMTPAuth = true;
        //Username to use for SMTP authentication - use full email address for gmail
        $mail->Username = "no.reply.hatchmarket@gmail.com";
        //Password to use for SMTP authentication
        $mail->Password = "Hatchmarket2016";

        //Set who the message is to be sent from
        //$mail->setFrom('support@10multi.id', 'Hatch Market - Sepuluh Multimedia Indonesia');

        //Set an alternative reply-to address
        $mail->addReplyTo('support@10multi.id', 'Hatch Market - Sepuluh Multimedia Indonesia');

        //Set who the message is to be sent to
        if (is_array($to)) {
            foreach ($to as $key => $value) {
                $mail->addAddress($value);
            }
        } else {
            $mail->addAddress($to);
        }

        //Set the subject line
        $mail->Subject = $subject;

        //Read an HTML message body from an external file, convert referenced images to embedded,
        //convert HTML into a basic plain-text alternative body
        $mail->msgHTML($message);

        //Replace the plain text body with one created manually
        $mail->AltBody = 'This is a plain-text message body';
        //Attach an image file
        //$mail->addAttachment('images/phpmailer_mini.png');
        //send the message, check for errors
        /*
		if (!$mail->send()) {
          echo "Mailer Error: " . $mail->ErrorInfo;
          //return false;
          } else {
          echo "Message sent!";
          //return true;
          } 
		*/  
        //send the message
        $mail->send();
		return $mail;
    }

    /**
     * This used for create session user, so only 1 user can access 1 account
     * The goal is to prevent multiple device access 1 account
     * @return string generated session
     * -abg
     */
    public static function createSession() {
        $_SESSION['extids'] = array();

        $ext = md5(uniqid(mt_rand(), true));

        $sid = substr($ext, 0, 5);
        XMI::begin();
        try {
            $playerid = $_SESSION[session_id()]['active_id'];

            XMI::exec("UPDATE player 
			SET sessid = ?, lastlog = ? , ver = ?
			WHERE id = ?", array(
                $sid,
                date(serverDateFormat),
                $_REQUEST['version'],
                $playerid
            ));

            XMI::commit();
        } catch (Exception $e) {
            XMI::rollback();
            $app->halt('500', $e->getMessage());
            $app->stop();
        }
        return $sid;
    }

    /**
     * Use this to identify the player that access this app.
     * Every access API request(POST/GET) must sent sessid param
     * @return integer id of player in database
     * -abg
     */
    public static function identifyRequest() {
        $app = \Slim\Slim::getInstance();

        $sessid = $app->request()->params('sessid');

        list($pid, $sid) = explode('-', $sessid);

        $row = XMI::getRow("SELECT id FROM player WHERE id=? AND sessid=?", array(
                    $pid,
                    $sid
        ));

        if (!$row['id']) {
            $app->response()->setStatus('511');
            $app->stop();
        }

        $_SESSION[session_id()]['active_id'] = $row['id'];
        $_SESSION['active_id'] = $_SESSION[session_id()]['active_id'];

        return $_SESSION['active_id'];
    }

    /**
     * Use this function to Delete directory of active player.
     * -abg
     */
    public static function deleteDiretoryPlayer() {
        $dir = Player_Model::getDirectory();
        $it = new RecursiveDirectoryIterator($dir, RecursiveDirectoryIterator::SKIP_DOTS);
        $files = new RecursiveIteratorIterator($it, RecursiveIteratorIterator::CHILD_FIRST);
        foreach ($files as $file) {
            if ($file->isDir()) {
                rmdir($file->getRealPath());
            } else {
                unlink($file->getRealPath());
            }
        }
        rmdir($dir);
    }

    /**
     * To make global date format (Y-m-d H:i:s) based on mysql style
     * @return
     * -abg
     */
    public static function getNowDateTime() {
        return date('Y-m-d H:i:s');
    }

    /**
     * Use this to compare object
     * @param $a object 1
     * @param $b object 2
     * @return -1,or,1
     * -abg
     */
    public static function sortingObjectsById($a, $b) {

        XMI::sortingObjectsById($a, $b);
        if ($a->id == $b->id) {
            return 0;
        }

        return ($a->id < $b->id) ? -1 : 1;
    }

    /**
     * To calculate date diff of future time from now
     * return  total, seconds, minutes, hours, days
     *
     * @param (string) clientDateFormat, date 'F d, Y H:i:s'
     * @return (object)
     * -abg
     */
    public static function getTimeRemaining($dateTimeClientFormat) {
        $output = new stdClass;

        $output->total = strtotime($dateTimeClientFormat) - time();
        $output->seconds = floor($output->total % 60);
        $output->minutes = floor(($output->total / 60) % 60);
        $output->hours = floor(($output->total / (60 * 60)) % 24);
        $output->days = floor($output->total / (60 * 60 * 24));

        return $output;
    }

    /**
     * Create random string
     * @param integer lenght of string
     * @return string
     * -abg
     */
    public static function generateRandomString($random_string_length) {
        $string = '';
        $characters = 'abcdefghijklmnopqrstuvwxyz0123456789';
        $max = strlen($characters) - 1;
        for ($i = 0; $i < $random_string_length; $i++) {
            $string .= $characters[mt_rand(0, $max)];
        }

        return strtoupper($string);
    }

    /**
     * Genrate Egg Code
     * -abg
     */
    public static function generateEggCode() {
        do {
            $newcode = self::generateRandomString(8);
            $row = self::getRow("SELECT id FROM eggcode WHERE code=?", array($newcode));
            if (!$row['id']) {
                return $newcode;
            }
        } while (0);
    }

    public static function TestSendMail() {
        //Create a new PHPMailer instance
        $mail = new PHPMailer;
        //Tell PHPMailer to use SMTP
        $mail->isSMTP();
        //Enable SMTP debugging
        // 0 = off (for production use)
        // 1 = client messages
        // 2 = client and server messages
        $mail->SMTPDebug = 0;
        //Ask for HTML-friendly debug output
        $mail->Debugoutput = 'html';
        //Set the hostname of the mail server
        $mail->Host = 'smtp.gmail.com';
        // use
        // $mail->Host = gethostbyname('smtp.gmail.com');
        // if your network does not support SMTP over IPv6
        //Set the SMTP port number - 587 for authenticated TLS, a.k.a. RFC4409 SMTP submission
        $mail->Port = 587;
        //Set the encryption system to use - ssl (deprecated) or tls
        $mail->SMTPSecure = 'tls';
        //Whether to use SMTP authentication
        $mail->SMTPAuth = true;
        //Username to use for SMTP authentication - use full email address for gmail
        $mail->Username = "redeemhatch.test@gmail.com";
        //Password to use for SMTP authentication
        $mail->Password = "test123test";

        //Set who the message is to be sent from
        $mail->setFrom('support@10multi.id', 'Hatch Market - Sepuluh Multimedia Indonesia');

        //Set an alternative reply-to address
        $mail->addReplyTo('support@10multi.id', 'Hatch Market - Sepuluh Multimedia Indonesia');

        //Set who the message is to be sent to
        if (is_array($to)) {
            foreach ($to as $key => $value) {
                $mail->addAddress($value);
            }
        } else {
            $mail->addAddress("faridrakh@gmail.com");
        }

        //Set the subject line
        $mail->Subject = "test";

        //Read an HTML message body from an external file, convert referenced images to embedded,
        //convert HTML into a basic plain-text alternative body
        $mail->msgHTML("test");

        //Replace the plain text body with one created manually
        $mail->AltBody = 'This is a plain-text message body';
        //Attach an image file
        //$mail->addAttachment('images/phpmailer_mini.png');
        //send the message, check for errors
        if (!$mail->send()) {
            echo "Mailer Error: " . $mail->ErrorInfo;
            //return false;
        } else {
            echo "Message sent!";
            //return true;
        }

        //$mail->send();
    }

    public static function broadcastMessage($text) {
        /* disabled sementara karna banyak notif yang muncul
        $query = http_build_query(array(
            'text' => $text
        ));
        $url = 'http://hatchmarket.southeastasia.cloudapp.azure.com:8080/notif?' . $query;

        $response = file_get_contents($url);
        return $response;
         * 
         */
    }

}

XMI::dbsetup('mysql');
