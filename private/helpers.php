<?php
function e($s){return htmlspecialchars((string)$s,ENT_QUOTES|ENT_SUBSTITUTE,'UTF-8');}
function check($ok,$msg='درخواست معتبر نیست.'){if(!$ok)throw new DomainException($msg);}
function post($k,$required=true,$max=8000){$v=$_POST[$k]??'';check(is_string($v)&&mb_check_encoding($v)&&mb_strlen($v)<=$max);$v=trim($v);check(!$required||$v!=='','فیلدهای ضروری را کامل کنید.');return $v;}
function redirect($url,$msg=''){global $db;if($db->inTransaction())$db->commit();if($msg)$_SESSION['notice']=$msg;header('Location: '.$url,true,303);exit;}
function limitHits($bucket,$seconds,$max){$b=mac($bucket);$now=time();sql('INSERT INTO limits VALUES(?,?,1) ON DUPLICATE KEY UPDATE hits=IF(since_time<=?,1,hits+1),since_time=IF(since_time<=?,?,since_time)',$b,$now,$now-$seconds,$now-$seconds,$now);check(one('SELECT hits FROM limits WHERE bucket=?',$b)['hits']<=$max,'تلاش بیش از حد؛ کمی بعد امتحان کنید.');}
function sms($mobile,$kind,$value){global $mode,$id;
 $method=setting('sms');
 if($method==='test'){
  check($mode!=='production','ارسال واقعی فعال نشده است.');
  if($kind==='otp')$_SESSION['test'][$id]=$value;
 }else{
  check($method==='kave'&&envv('ALLOW_SMS','0')==='1'&&function_exists('curl_init'),'تنظیمات پیامک کامل نیست.');
  $api=envv('KAVE_KEY');$template=envv($kind==='otp'?'OTP_TEMPLATE':'LINK_TEMPLATE');
  $ch=curl_init('https://api.kavenegar.com/v1/'.rawurlencode($api).'/verify/lookup.json');
  curl_setopt_array($ch,[CURLOPT_POSTFIELDS=>http_build_query(['receptor'=>$mobile,'template'=>$template,'token'=>$value]),CURLOPT_TIMEOUT=>10,CURLOPT_RETURNTRANSFER=>true]);
  $data=json_decode((string)curl_exec($ch),true);check(($data['return']['status']??0)===200,'ارسال پیامک ناموفق بود.');
 }
 sql('INSERT INTO sms_logs(contract_id,mobile,mode,sent) VALUES(?,?,?,?)',$id,$mobile,$method,time());audit($id,($kind==='otp'?'ارسال کد':'ارسال لینک').' / '.$method);
}
function imageInput(){
 $file=$_FILES['upload']??null;
 if($file&&$file['error']!==UPLOAD_ERR_NO_FILE){check($file['error']===0&&is_uploaded_file($file['tmp_name'])&&$file['size']<=1500000,'فایل بیش از حد بزرگ یا نامعتبر است.');$raw=file_get_contents($file['tmp_name']);}
 else{$str=post('drawing',true,2100000);check(str_starts_with($str,'data:image/png;base64,'));$raw=base64_decode(substr($str,22),true);}
 $size=$raw?@getimagesizefromstring($raw):false;
 check($size&&in_array($size[2],[IMAGETYPE_PNG,IMAGETYPE_JPEG])&&$size[0]*$size[1]<=5000000&&min($size[0],$size[1])>=20,'فقط PNG یا JPEG تا ۵ مگاپیکسل');
 $src=@imagecreatefromstring($raw);check($src);$scale=min(1,900/$size[0],500/$size[1]);$w=max(1,(int)($scale*$size[0]));$h=max(1,(int)($scale*$size[1]));$out=imagecreatetruecolor($w,$h);imagefill($out,0,0,0xffffff);imagecopyresampled($out,$src,0,0,0,0,$w,$h,$size[0],$size[1]);
 $ink=0;for($x=0;$x<$w&&$ink<30;$x++)for($y=0;$y<$h;$y++)if((imagecolorat($out,$x,$y)>>16)<220)$ink++;
 check($ink>=30,'تصویر امضا خالی است.');ob_start();imagepng($out);return ob_get_clean();
}
function form($act){echo '<form method="post" enctype="multipart/form-data"><input type="hidden" name="csrf" value="'.$_SESSION['csrf'].'"><input type="hidden" name="act" value="'.$act.'">';}
function btn($label,$icon='check'){echo '<button><i data-lucide="'.$icon.'"></i>'.$label.'</button></form>';}
function field($k,$label,$v='',$type='text',$required=true){$attr=' name="'.$k.'" '.($required?'required':'');echo '<label>'.e($label).($type==='area'?'<textarea rows="'.($k==='body'?10:3).'"'.$attr.'>'.e($v).'</textarea>':'<input type="'.$type.'"'.$attr.' value="'.e($v).'">').'</label>';}
function badge($state){global $states;return '<span class="tag '.$state.'">'.$states[$state].'</span>';}
function num($id){return 'ITC-'.str_pad($id,6,'0',STR_PAD_LEFT);}
