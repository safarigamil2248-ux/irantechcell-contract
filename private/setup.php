<?php
if(PHP_SAPI!=='cli')exit;
require __DIR__.'/core.php';
if(!one("SELECT 1 FROM information_schema.tables WHERE table_schema=DATABASE() AND table_name='users'")){
 [$tables,$triggers]=explode('DELIMITER //',file_get_contents(__DIR__.'/schema.sql'));
 foreach(explode(';',$tables) as $s)if(trim($s))$db->exec($s);
 foreach(explode('//',explode('DELIMITER ;',$triggers)[0]) as $s)if(trim($s))$db->exec($s);
}
if(!one('SELECT id FROM users')){
 $pass=envv('ADMIN_PASSWORD');$mobile=envv('ADMIN_MOBILE');
 if(strlen($pass)<16||strlen($pass)>72||!preg_match('/^09[0-9]{9}$/D',$mobile)){fwrite(STDERR,"Invalid admin configuration\n");exit(1);}
 sql("INSERT INTO users(login,mobile,pass) VALUES('admin',?,?)",$mobile,password_hash($pass,PASSWORD_DEFAULT));
}
if($mode!=='production'&&envv('SEED','0')==='1'&&!one('SELECT id FROM contracts')){
 $db->beginTransaction();$body="ماده ۱ ـ این متن صرفاً آزمایشی است و اثر حقوقی ندارد.\nماده ۲ ـ نماینده گزارش ماهانه ارائه می‌کند.\nتبصره ـ گزارش باید مکتوب باشد.";
 sql('INSERT INTO contract_templates(title,body) VALUES(?,?)','نمونه آزمایشی فروش',$body);
 foreach(['سارا','نوید','رضا'] as $i=>$name)createContract(['demo'=>true,'full_name'=>$name.' آزمایشی','father'=>'نمونه','national'=>'000000000'.$i,'mobile'=>'0900000000'.$i,'postal'=>'0000000000','address'=>'نشانی آزمایشی','birth'=>'','issued'=>date('Y-m-d'),'start'=>date('Y-m-d'),'end'=>date('Y-m-d',strtotime('+1 year')),'kind'=>'فروش آزمایشی','rate'=>'5','payment'=>'ماهانه','duties'=>'ثبت سفارش','ours'=>'تأمین کالا','notes'=>'فاقد اعتبار','body'=>$body],one('SELECT id FROM users')['id']);
 $db->commit();
}
echo "Ready\n";
