<?php 
if (session_status() == PHP_SESSION_NONE) {
    session_start();
}
if(!empty($_SERVER['HTTP_X_FORWARDED_PROTO']))
    $link = explode(',', $_SERVER['HTTP_X_FORWARDED_PROTO'])[0];
elseif(isset($_SERVER['HTTPS']) && $_SERVER['HTTPS'] === 'on') 
    $link = "https"; 
else
    $link = "http"; 
$host = $_SERVER['HTTP_X_FORWARDED_HOST'] ?? $_SERVER['HTTP_HOST'] ?? 'localhost';
if(!empty($_SERVER['HTTP_X_FORWARDED_PROTO']) || getenv('RENDER'))
    $host = preg_replace('/:\d+$/', '', $host);
$link .= "://"; 
$link .= $host; 
$link .= $_SERVER['REQUEST_URI'];
if(!isset($_SESSION['userdata']) && !strpos($link, 'login.php')){
	redirect('admin/login.php');
}
if(isset($_SESSION['userdata']) && strpos($link, 'login.php')){
	redirect('admin/index.php');
}
$module = array('','admin','faculty','student');
if(isset($_SESSION['userdata']) && (strpos($link, 'index.php') || strpos($link, 'admin/')) && $_SESSION['userdata']['login_type'] !=  1){
	echo "<script>alert('Access Denied!');location.replace('".base_url.$module[$_SESSION['userdata']['login_type']]."');</script>";
    exit;
}
