<?php
if(!defined('PHP_VERSION')||!isset($action))exit;
if($page==='login'&&$action==='login'){
 limitHits('login:'.$_SERVER['REMOTE_ADDR'],600,10);
 $u=one('SELECT * FROM users WHERE login=?',post('login'));
 if(!$u||!password_verify(post('pass'),$u['pass'])){audit(null,'ورود ناموفق');redirect('./','نام کاربری یا رمز درست نیست.');}
 session_regenerate_id(true);$_SESSION=['uid'=>$u['id'],'rev'=>$u['revision']];$actor='admin:'.$u['id'];audit(null,'ورود مدیر');redirect('./');
}
if(!$public&&$user&&$verify===null){
 if($action==='logout'){audit(null,'خروج مدیر');$_SESSION=[];session_destroy();redirect('./');}
 if($action==='password'){
  limitHits('password'.$user['id'],600,8);$new=post('new');
  check(password_verify(post('current'),$user['pass'])&&!password_verify($new,$user['pass'])&&strlen($new)>=14&&strlen($new)<=72&&$new===post('repeat'),'رمز فعلی یا تکرار آن نادرست است. رمز جدید باید متفاوت و بین ۱۴ تا ۷۲ بایت باشد.');
  sql('UPDATE users SET pass=?,reset_required=0,revision=revision+1 WHERE id=?',password_hash($new,PASSWORD_DEFAULT),$user['id']);
  audit(null,'تغییر رمز');session_regenerate_id(true);$_SESSION=[];redirect('./','رمز تغییر کرد. دوباره وارد شوید.');
 }
}
if($admin){
 switch($action){
 case 'store':sql("UPDATE system_settings SET val=? WHERE setting='store'",post('store'));audit(null,'تغییر اطلاعات فروشگاه');redirect('?p=settings','ذخیره شد.');
 case 'sms':
  $v=post('sms');check(($v==='test'&&$mode!=='production')||($v==='kave'&&envv('ALLOW_SMS','0')==='1'&&envv('KAVE_KEY','')&&envv('OTP_TEMPLATE','')&&envv('LINK_TEMPLATE','')&&function_exists('curl_init')),'ابتدا تنظیمات سرویس واقعی را در محیط وارد کنید.');
  $db->beginTransaction();sql("UPDATE system_settings SET val=? WHERE setting='sms'",$v);sql('DELETE FROM otp_codes');audit(null,'تغییر سرویس پیامک: '.$v);redirect('?p=sms','ذخیره شد.');
 case 'template':sql('INSERT INTO contract_templates(title,body) VALUES(?,?)',post('title',true,120),post('body',true,50000));redirect('?p=settings','قالب ذخیره شد.');
 case 'remove':sql('DELETE FROM contract_templates WHERE id=?',(int)post('template'));redirect('?p=settings');
 case 'rep':case 'create':
  $values=[];
  foreach($person as $k=>$label)$values[$k]=post($k,$k!=='birth',$k==='address'?1500:150);
  check(preg_match('/^09\d{9}$/D',$values['mobile'])&&preg_match('/^\d{10}$/D',$values['national'])&&preg_match('/^\d{10}$/D',$values['postal']),'موبایل باید ۱۱ رقم و کد ملی و پستی ۱۰ رقم انگلیسی باشند.');
  if($action==='rep'){saveRep($values);audit(null,'ذخیره مشخصات نماینده');redirect('?p=reps','مشخصات ذخیره شد.');}
  foreach($terms as $k=>$label)$values[$k]=post($k,$k!=='notes',$k==='body'?50000:8000);
  foreach(['start','end','issued'] as $k){$date=DateTimeImmutable::createFromFormat('!Y-m-d',$values[$k]);check($date&&$date->format('Y-m-d')===$values[$k],'تاریخ نامعتبر است.');}
  check($values['start']<=$values['end']&&is_numeric($values['rate'])&&$values['rate']>=0&&$values['rate']<=100,'بازه زمانی یا درصد پورسانت درست نیست.');
  $parent=(int)post('parent',false);if($parent)check(one('SELECT id FROM contracts WHERE id=?',$parent));
  $db->beginTransaction();$newId=createContract($values,$user['id'],$parent?:null);
  if($parent)audit($parent,'ایجاد نسخه جدید '.num($newId));redirect('?p=detail&id='.$newId,'قرارداد ایجاد شد. لینک را برای نماینده بفرستید.');
 case 'cancel':check($c&&in_array($c['state'],['open','review']));$reason=post('reason');sql("UPDATE contracts SET state='cancel',reason=? WHERE id=?",$reason,$id);audit($id,'رد / لغو: '.$reason);redirect($self);
 case 'send':check($c&&$c['state']==='open');limitHits('link'.$id,3600,3);sms($d['mobile'],'link',linkFor($c));redirect($self,$smsMode==='test'?'ارسال شبیه‌سازی شد؛ لینک را کپی کنید.':'لینک ارسال شد.');
 }
}
check($page==='detail'&&$can&&($public||$admin),'این عملیات مجاز نیست.');
check($mode!=='production'||$smsMode==='kave','پیامک واقعی هنوز فعال نشده است.');
if($action==='request'){
 check(post('agree')==='yes','پذیرش مفاد الزامی است.');
 limitHits('otp'.$mobile,3600,6);limitHits('cooldown'.$mobile,60,1);
 $code=(string)random_int(100000,999999);
 sql('REPLACE INTO otp_codes(contract_id,party,binding,digest,expires) VALUES(?,?,?,?,?)',$id,$party,$binding,mac($binding.$code),time()+180);
 audit($id,'پذیرش مفاد قرارداد');audit($id,'درخواست کد یک‌بارمصرف');sms($mobile,'otp',$code);redirect($self.'#sign');
}
check($active,'کد منقضی یا قفل شده است. صفحه را تازه کنید.');
if($action==='verify'){
 check(!$otp['verified']);
 if(!hash_equals($otp['digest'],mac($binding.post('code')))){
  sql('UPDATE otp_codes SET attempts=attempts+1 WHERE contract_id=? AND party=?',$id,$party);audit($id,'کد نادرست');redirect($self.'#sign','کد نادرست است.');
 }
 sql("UPDATE otp_codes SET verified=1,digest='',expires=? WHERE contract_id=? AND party=?",time()+600,$id,$party);unset($_SESSION['test'][$id]);audit($id,'تأیید موبایل / '.$smsMode);redirect($self.'#sign');
}
check($action==='sign'&&$otp['verified']);$image=imageInput();
sql('INSERT INTO contract_signatures(contract_id,party,image) VALUES(?,?,?)',$id,$party,$image);
audit($id,$public?'ثبت امضای نماینده':'ثبت امضای مدیر');
if(!$public){check(one("SELECT 1 FROM contract_signatures WHERE party='rep' AND contract_id=?",$id));audit($id,'تأیید نهایی مدیر');makePdf($c);}
sql('UPDATE contracts SET state=? WHERE id=?',$public?'review':'final',$id);sql('DELETE FROM otp_codes WHERE contract_id=?',$id);redirect($self,'امضا ثبت شد.');
