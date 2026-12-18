<?php
ob_start();
header('Content-Type: text/html; charset=utf-8');
header('Cache-Control: no-store');
header('Referrer-Policy: no-referrer');
header('X-Content-Type-Options: nosniff');
header("Content-Security-Policy: default-src 'self'; object-src 'none'; base-uri 'none'; frame-ancestors 'none'; form-action 'self'; img-src 'self' data: blob:; style-src 'self' 'unsafe-inline'");
set_exception_handler(function(Throwable $ex){
 global $db;
 if(isset($db)&&$db->inTransaction())$db->rollBack();
 ob_clean();$known=$ex instanceof DomainException;
 if(!$known)error_log(get_class($ex).' '.$ex->getCode().' '.basename($ex->getFile()).':'.$ex->getLine());
 http_response_code($known?400:500);
 echo '<html dir="rtl" lang="fa"><link rel="stylesheet" href="assets/style.css"><main class="small"><section><h2>درخواست انجام نشد</h2><p>'.($known?htmlspecialchars($ex->getMessage()):'خطای داخلی؛ تنظیمات و گزارش سرور را بررسی کنید.').'</p><button id="back">بازگشت</button></section></main><script src="assets/app.js"></script></html>';
});
require 'private/core.php';require 'private/helpers.php';require 'private/pdf.php';
if($mode==='local')check(in_array($_SERVER['REMOTE_ADDR'],['127.0.0.1','::1']),'فقط دسترسی محلی مجاز است.');
if($mode==='staging'){
 $gate=envv('STAGING_PASSWORD');
 if(strlen($gate)<16||!hash_equals($gate,$_SERVER['PHP_AUTH_PW']??'')||($_SERVER['PHP_AUTH_USER']??'')!=='tester'){
 header('WWW-Authenticate: Basic realm="ITC staging"');http_response_code(401);exit('Private staging');}
}
ini_set('session.use_strict_mode','1');ini_set('session.use_only_cookies','1');
session_name('itc'.substr(hash('sha256',$base),0,10));
session_set_cookie_params(['path'=>parse_url($base,PHP_URL_PATH)?:'/','secure'=>$mode!='local','httponly'=>true,'samesite'=>'Lax']);session_start();
if(($_SESSION['last']??time())<time()-1800){$_SESSION=[];session_regenerate_id(true);}
$_SESSION['last']=time();$_SESSION['csrf']??=bin2hex(random_bytes(32));
$user=one('SELECT * FROM users WHERE id=? AND revision=?',$_SESSION['uid']??0,$_SESSION['rev']??0);
$token=$_GET['t']??null;$verify=$_GET['verify']??null;$public=$token!==null;
$admin=$user&&!$user['reset_required']&&!$public&&$verify===null;
$actor=$public?'rep':($user?'admin:'.$user['id']:'guest');
$page=$verify!==null?'verify':($public?'detail':(!$user?'login':(!$admin?'password':($_GET['p']??'home'))));
$post=$_SERVER['REQUEST_METHOD']==='POST';$action='';
if($post){check(hash_equals($_SESSION['csrf'],post('csrf')),'نشست معتبر نیست؛ صفحه را تازه کنید.');$action=post('act');}
$c=null;
if($page==='detail'){
 if($post)$db->beginTransaction();
 $c=one('SELECT * FROM contracts WHERE '.($public?'token_hash':'id').'=?'.($post?' FOR UPDATE':''),$public?hash('sha256',$token):(int)($_GET['id']??0));
 check($c,'قرارداد یافت نشد.');$id=$c['id'];$d=json_decode($c['snapshot'],true);
 $self=$public?'?t='.rawurlencode($token):'?p=detail&id='.$id;
 $party=$public?'rep':'admin';$mobile=$public?$d['mobile']:$user['mobile'];
 $can=$c['state']===($public?'open':'review');$smsMode=setting('sms');
 $binding=mac(implode(':',[session_id(),$id,$party,$mobile,$smsMode,$mode]));
 $otp=one('SELECT * FROM otp_codes WHERE contract_id=? AND party=?',$id,$party);
 $active=$otp&&hash_equals($binding,$otp['binding'])&&$otp['expires']>=time()&&$otp['attempts']<5;
 if(isset($_GET['pdf'])&&!$post){
  check($c['state']==='final');$doc=one('SELECT * FROM documents WHERE contract_id=?',$id);
  check($doc&&hash_equals($doc['digest'],hash('sha256',$doc['pdf'])),'هش سند مطابقت ندارد.');audit($id,'دانلود PDF');
  header('Content-Type: application/pdf');header('Content-Disposition: attachment; filename="'.num($id).'.pdf"');echo $doc['pdf'];exit;
 }
}
if($post)require 'private/actions.php';
require 'private/views.php';
