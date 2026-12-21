<?php
if(!isset($db))exit;
session_name('AJIBADMIN');
ini_set('session.use_strict_mode','1');
session_start(['cookie_httponly'=>true,'cookie_samesite'=>'Strict','cookie_secure'=>!empty($_SERVER['HTTPS'])&&$_SERVER['HTTPS']!=='off']);
function back($m){$_SESSION['msg']=$m;header('Location: admin.php',true,303);exit;}
$token=$_SESSION['csrf']??=bin2hex(random_bytes(32));
$hash=$db->query('SELECT sandi FROM akun')->fetchColumn();
$admin=$hash&&($_SESSION['last']??0)>time()-1800;
if($admin)$_SESSION['last']=time();
