<?php
class AppModules {
	static function prevent_unauthorized(){
		$app = \Slim\Slim::getInstance();
		
		//-- batasi penggunaan index.php
		if (in_array('index.php', explode('/', $_SERVER['REQUEST_URI']))) {
			$app->redirect(baseurl.'/');
		}

		//-- cek halaman root jika sudah/belum login
		$pathinfo = $app->request()->getResourceUri();
		$array = explode('/', $pathinfo);
		$namamodule = $array[1];
		$exceptions = array('','login', 'logout');

		// if(!in_array($namamodule, $exceptions) && !isset($_SESSION['login_admin'])){
		// 	$app->halt(403, '403 dilarang');
		// }

		// if(isset($_SESSION['login_admin'])){
		// 	self::cekSessionLoginUser();
		// }
	}
	static function cekSessionLoginUser(){
		$row = izy::getRow('SELECT sessid 
			FROM tb_user
			WHERE id=?', array($_SESSION['login_admin']['id']));
		$loginuser = (object)$row;

		if($loginuser->sessid != $_SESSION['login_admin']['sessid']){
			unset($_SESSION['login_admin']);
			$app = \Slim\Slim::getInstance();
			$app->halt(403, '403 dilarang');
		}
	}
	static function init_controllers(){
		$folderpath = basepath.'/modules/controllers'; 
		$controller_folder = scandir($folderpath);
		foreach ($controller_folder as $file_controller) {
		  if(pathinfo($file_controller, PATHINFO_EXTENSION) == 'php'){
		    include_once $folderpath.DIRECTORY_SEPARATOR.$file_controller;
		  }
		}		
	}

	static function init_models(){
		$folderpath = basepath.'/modules/models'; 
		$foldertarget = scandir($folderpath);
		foreach ($foldertarget as $file) {
		  if(pathinfo($file, PATHINFO_EXTENSION) == 'php'){
		    include_once $folderpath.DIRECTORY_SEPARATOR.$file;
		  }
		}		
	}
	static function init_helpers(){
		$folderpath = basepath.'/modules/helpers'; 
		$foldertarget = scandir($folderpath);
		foreach ($foldertarget as $file) {
		  if(pathinfo($file, PATHINFO_EXTENSION) == 'php'){
		    include_once $folderpath.DIRECTORY_SEPARATOR.$file;
		  }
		}		
	}

	static function init_routers(){
		include basepath.'/modules/AppRouters.php';
	}

	static function maintain_image($data,$name = ""){
		if (filter_var($data, FILTER_VALIDATE_URL)) {
			return str_replace(baseurlroot, '[baseurlroot]', $data);
		}
		$target_dir_web ="../images/android";
		if (!file_exists($target_dir_web)) mkdir($target_dir_web,0755,TRUE);

		list($type, $data) = explode(';', $data);
		list(, $data)      = explode(',', $data);
		$data = base64_decode($data);
		$extension = substr($type, strpos($type, "/") + 1);

		$nama_file = $name.time().".$extension";
		$target_file = $target_dir_web."/".$nama_file;
		file_put_contents($target_file, $data);

		$url_file = str_replace('..',baseurlroot, $target_file) ;
		$url_return = str_replace(baseurlroot, '[baseurlroot]', $url_file);

		return $url_return;

	}

}

?>