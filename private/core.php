<?php
ini_set('display_errors','0');
date_default_timezone_set('Asia/Tehran');
function envv($k,$default=null){$v=getenv($k);if($v===false)$v=$default;if($v===null)throw new Exception("Missing $k");return $v;}
$mode=envv('APP_ENV');$base=rtrim(envv('APP_URL'),'/').'/';$appSecret=envv('APP_KEY');
if(strlen($appSecret)<32||!in_array($mode,['local','staging','production'])||($mode!='local'&&!str_starts_with($base,'https://')))throw new Exception('Invalid environment');
$db=new PDO('mysql:host='.envv('DB_HOST').';port='.envv('DB_PORT','3306').';dbname='.envv('DB_NAME').';charset=utf8mb4',envv('DB_USER'),envv('DB_PASS'),[PDO::ATTR_EMULATE_PREPARES=>false,PDO::ATTR_ERRMODE=>PDO::ERRMODE_EXCEPTION,PDO::ATTR_DEFAULT_FETCH_MODE=>PDO::FETCH_ASSOC]);
$db->exec("SET time_zone='+03:30'");
function sql($s,...$args){global $db;$q=$db->prepare($s);$q->execute($args);return $q;}
function one($s,...$args){return sql($s,...$args)->fetch();}
function setting($s){return one('SELECT val FROM system_settings WHERE setting=?',$s)['val'];}
function mac($x){global $appSecret;return hash_hmac('sha256',$x,$appSecret);}
function linkFor($c){global $base;return $base.'?t='.mac('link'.$c['nonce']);}
function audit($id,$msg){global $actor;sql('INSERT INTO contract_events(contract_id,actor,detail,ip) VALUES(?,?,?,?)',$id,$actor??'setup',$msg,$_SERVER['REMOTE_ADDR']??'cli');}
$person=['full_name'=>'نام و نام خانوادگی','father'=>'نام پدر','national'=>'کد ملی','mobile'=>'موبایل','address'=>'نشانی','postal'=>'کد پستی','birth'=>'شماره شناسنامه (اختیاری)'];
$terms=['issued'=>'تاریخ تنظیم','start'=>'شروع همکاری','end'=>'پایان همکاری','kind'=>'نوع همکاری','rate'=>'درصد پورسانت','payment'=>'شرایط و مبلغ پرداخت','duties'=>'تعهدات نماینده','ours'=>'تعهدات فروشگاه','notes'=>'توضیحات تکمیلی','body'=>'مواد و تبصره‌ها'];
$states=['open'=>'در انتظار امضای نماینده','review'=>'در انتظار تأیید مدیر','final'=>'نهایی‌شده','cancel'=>'لغوشده'];
function saveRep($d){global $person,$db;sql('INSERT INTO representatives(national,full_name,mobile,profile) VALUES(?,?,?,?) ON DUPLICATE KEY UPDATE id=LAST_INSERT_ID(id), full_name=VALUES(full_name),mobile=VALUES(mobile),profile=VALUES(profile)',$d['national'],$d['full_name'],$d['mobile'],json_encode(array_intersect_key($d,$person),JSON_THROW_ON_ERROR));return $db->lastInsertId();}
function createContract($d,$uid,$parent=null){global $db;$rep=saveRep($d);$n=bin2hex(random_bytes(16));$d['store']=setting('store');sql('INSERT INTO contracts(rep,creator,parent_id,token_hash,nonce,tracking,snapshot) VALUES(?,?,?,?,?,?,?)',$rep,$uid,$parent,hash('sha256',mac('link'.$n)),$n,bin2hex(random_bytes(16)),json_encode($d,JSON_THROW_ON_ERROR));$id=$db->lastInsertId();audit($id,'ایجاد قرارداد و لینک اختصاصی');return $id;}
