<?php
if(!isset($page))exit;
$menu=['home'=>['داشبورد','layout-dashboard'],'new'=>['ایجاد قرارداد جدید','file-plus-2'],'list'=>['مدیریت قراردادها','files'],'reps'=>['مدیریت نمایندگان','users'],'archive'=>['آرشیو قراردادها','archive'],'settings'=>['تنظیمات سامانه','settings'],'sms'=>['تنظیمات پیامک','message-square']];
function passwordBox(){form('password');field('current','رمز فعلی','','password');field('new','رمز جدید (۱۴ تا ۷۲ بایت)','','password');field('repeat','تکرار رمز جدید','','password');btn('تغییر رمز','key-round');}
function personBox($v){global $person;echo '<div class="grid">';foreach($person as $k=>$l)field($k,$l,$v[$k]??'',$k==='address'?'area':'text',$k!=='birth');echo '</div>';}
function docList($page){global $states;
 $query=trim($_GET['q']??'');$filter=$_GET['state']??'';$from=$_GET['from']??'';$to=$_GET['to']??'';
 if($page!=='home'){?>
 <form class="filters"><input name="p" type="hidden" value="<?=$page?>"><label>جست‌وجو<input name="q" value="<?=e($query)?>" placeholder="شماره، نام، موبایل…"></label><label>وضعیت<select name="state"><option value="">همه</option><?php foreach($states as $k=>$l)if($page!=='archive'||in_array($k,['cancel','final']))echo '<option value="'.$k.'" '.($filter===$k?'selected':'').'>'.$l.'</option>';?></select></label>
 <?php field('from','ثبت از',$from,'date',false);field('to','تا',$to,'date',false);?><button><i data-lucide="search"></i>اعمال</button><a href="?p=<?=$page?>">بازنشانی</a></form><?php }
 $where=$page==='archive'?"state IN ('final','cancel')":'1';$args=[];
 foreach(['state = ?'=>$filter,'DATE(created)>=?'=>$from,'DATE(created)<=?'=>$to] as $cond=>$value)if($value!==''){$where.=' AND '.$cond;$args[]=$value;}
 if($query!==''){$where.=" AND (id=? OR JSON_UNQUOTE(JSON_EXTRACT(snapshot,'$.full_name')) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(snapshot,'$.mobile')) LIKE ? OR JSON_UNQUOTE(JSON_EXTRACT(snapshot,'$.kind')) LIKE ?)";$s='%'.$query.'%';array_push($args,(int)str_ireplace('ITC-','',$query),$s,$s,$s);}
 $n=max(1,min(100000,(int)($_GET['n']??1)));$size=$page==='home'?6:25;$offset=($n-1)*$size;
 $rows=sql("SELECT * FROM contracts WHERE $where ORDER BY id DESC LIMIT ".($size+1)." OFFSET $offset",...$args)->fetchAll();
 echo '<div class="scroll"><table><thead><tr><th>شماره</th><th>نماینده</th><th>موبایل</th><th>تاریخ ثبت</th><th>همکاری</th><th>وضعیت</th><th>عملیات</th></tr></thead><tbody>';
 foreach(array_slice($rows,0,$size) as $r){$d=json_decode($r['snapshot'],true);$href='?p=detail&id='.$r['id'];echo '<tr><td><a href="'.$href.'">'.num($r['id']).'</a></td><td>'.e($d['full_name']).'</td><td>'.e($d['mobile']).'</td><td>'.substr($r['created'],0,10).'</td><td>'.e($d['kind']).'</td><td>'.badge($r['state']).'</td><td><a href="'.$href.'">جزئیات</a> · <a href="'.$href.'#events">سوابق</a> <button class="copy" data-link="'.e(linkFor($r)).'" title="کپی لینک"><i data-lucide="copy"></i></button>'.($r['state']==='final'?'<a href="'.$href.'&pdf=1">PDF</a>':'').'</td></tr>';}
 echo '</tbody></table></div>';if(!$rows)echo '<p>قراردادی پیدا نشد.</p>';if($page!=='home')foreach([-1=>'قبلی',1=>'بعدی'] as $j=>$title)if(($j<0&&$n>1)||($j>0&&count($rows)>$size))echo '<a class="btn" href="?'.e(http_build_query(['n'=>$n+$j]+$_GET)).'">'.$title.'</a> ';
}
?>
<!doctype html><html dir="rtl" lang="fa"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1"><title>قراردادها | ایران تک سل</title><link rel="stylesheet" href="assets/style.css"><script defer src="assets/icons.js"></script><script defer src="assets/pad.js"></script><script defer src="assets/app.js"></script></head><body>
<header><div class="brand"><i data-lucide="layers"></i><div>ایران تک سل<small>IRAN TECH CELL</small></div></div><span><?=$mode==='production'?'سامانه قرارداد':'محیط آزمایشی • '.e($mode)?></span><?php if($admin)echo '<button id="menu"><i data-lucide="menu"></i>منو</button>';?></header>
<?php if($admin){echo '<nav>';foreach($menu as $key=>[$title,$icon])echo '<a class="'.($key===$page?'selected':'').'" href="?p='.$key.'"><i data-lucide="'.$icon.'"></i>'.$title.'</a>';form('logout');btn('خروج از حساب','log-out');echo '</nav>'; }?>
<main class="<?=$admin?'admin':($page==='detail'?'guest':'small')?>">
<?php if(isset($_SESSION['notice'])){echo '<div class="notice">'.e($_SESSION['notice']).'</div>';unset($_SESSION['notice']);}
if($admin)echo '<div class="row"><h1>'.($menu[$page][0]??'جزئیات قرارداد').'</h1><small>مدیر فروشگاه • '.date('Y/m/d').'</small></div>';
switch($page){
case 'login':echo '<section><div class="symbol"><i data-lucide="shield-check"></i></div><h1>ورود مدیر فروشگاه</h1><p>سامانه مدیریت قراردادهای ایران تک سل</p>';form('login');field('login','نام کاربری');field('pass','رمز عبور','','password');btn('ورود امن','log-in');echo '</section>';break;
case 'password':echo '<section><h1>تغییر رمز اولیه الزامی است</h1>';passwordBox();form('logout');btn('خروج','log-out');echo '</section>';break;
case 'verify':
 $r=one("SELECT c.id,d.digest FROM contracts c JOIN documents d ON c.id=d.contract_id WHERE c.tracking=? AND c.state='final'",$verify);
 echo '<section><h2>بررسی اصالت سند</h2>';if(!$r)echo 'نسخه نهایی یافت نشد.';else echo '<p>نسخه نهایی '.num($r['id']).' ثبت شده است. برای مطابقت دقیق، فایل را انتخاب کنید. فایل از دستگاه شما خارج نمی‌شود.</p><bdi id="digest">'.e($r['digest']).'</bdi><input type="file" id="compare" accept="application/pdf"><strong id="match"></strong>';echo '</section>';break;
case 'home':
 $counts=['all'=>0]+array_fill_keys(array_keys($states),0);foreach(sql('SELECT state,COUNT(*) AS cnt FROM contracts GROUP BY state') as $r){$counts[$r['state']]=$r['cnt'];$counts['all']+=$r['cnt'];}$counts['people']=one('SELECT COUNT(*) AS cnt FROM representatives')['cnt'];
 echo '<div class="hero row"><div><h2>مرکز مدیریت قراردادها</h2>از تنظیم قرارداد تا ثبت امضای دو طرف</div><a class="btn" href="?p=new"><i data-lucide="plus"></i>قرارداد جدید</a></div><div class="stats">';
 foreach(['all'=>'کل قراردادها']+$states+['people'=>'نمایندگان'] as $key=>$title){$icons=['all'=>'files','open'=>'pen-line','review'=>'clock','final'=>'circle-check','cancel'=>'ban','people'=>'users'];echo '<a href="?p='.($key==='people'?'reps':'list&state='.($key==='all'?'':$key)).'"><i data-lucide="'.$icons[$key].'"></i><strong>'.$counts[$key].'</strong>'.$title.'</a>';}
 echo '</div><section><div class="row"><h3>آخرین قراردادها</h3><a href="?p=list">مشاهده همه ←</a></div>';docList($page);echo '</section>';break;
case 'archive':case 'list':echo '<section>';docList($page);echo '</section>';break;
case 'new':case 'reps':
 $parent=$page==='new'?(int)($_GET['parent']??0):0;
 $record=$parent?one('SELECT snapshot AS profile FROM contracts WHERE id=?',$parent):one('SELECT profile FROM representatives WHERE id=?',(int)($_GET['rep']??0));$v=json_decode($record['profile']??'[]',true);$v['issued']=date('Y-m-d');
 echo '<section><h3>مشخصات نماینده</h3><p>با ذخیره، مشخصات نماینده بر اساس کد ملی به‌روز می‌شود. سوابق قبلی تغییر نمی‌کنند.</p>';form($page==='new'?'create':'rep');personBox($v);
 if($page==='reps'){btn('ذخیره نماینده');echo '</section><section><div class="scroll"><table><tr><th>نام</th><th>موبایل</th><th>کد ملی</th><th>عملیات</th></tr>';foreach(sql('SELECT * FROM representatives ORDER BY id DESC') as $r)echo '<tr><td>'.e($r['full_name']).'</td><td>'.e($r['mobile']).'</td><td>'.e($r['national']).'</td><td><a href="?p=reps&rep='.$r['id'].'">ویرایش</a> · <a href="?p=new&rep='.$r['id'].'">قرارداد جدید</a></td></tr>';echo '</table></div></section>';break;}
 echo '<input type="hidden" name="parent" value="'.$parent.'"><h3>شرایط قرارداد '.($parent?'• نسخه جدید '.num($parent):'').'</h3><div class="grid">';
 foreach($terms as $k=>$label)if($k!=='body')field($k,$label,$v[$k]??'',in_array($k,['start','issued','end'])?'date':(in_array($k,['kind','rate'])?'text':'area'),$k!=='notes');
 echo '</div><h3>ویرایش متن قرارداد</h3><select id="templates"><option value="">انتخاب قالب (جایگزین متن)</option>';foreach(sql('SELECT * FROM contract_templates ORDER BY id DESC') as $t)echo '<option value="'.e($t['body']).'">'.e($t['title']).'</option>';echo '</select><div class="tools"><button type="button" data-add="ماده">+ ماده</button> <button type="button" data-add="تبصره">+ تبصره</button> <button type="button" id="erase">حذف سطر</button></div>';
 field('body','متن کامل',$v['body']??'','area');btn('ثبت و ساخت لینک','link');echo '</section>';break;
case 'settings':echo '<section>';form('store');field('store','نام و مشخصات کامل طرف اول',setting('store'),'area');btn('ذخیره');echo '</section><section><h3>قالب‌های قرارداد</h3>';foreach(sql('SELECT * FROM contract_templates') as $t){echo '<details><summary>'.e($t['title']).'</summary><div class="text">'.e($t['body']).'</div>';form('remove');echo '<input type="hidden" name="template" value="'.$t['id'].'">';btn('حذف قالب','trash');echo '</details>';}
 form('template');field('title','نام قالب جدید');field('body','متن قالب','','area');btn('افزودن قالب');echo '</section><section><h3>امنیت حساب</h3>';passwordBox();echo '</section>';break;
case 'sms':echo '<section><h3>روش ارسال • '.(setting('sms')==='test'?'آزمایشی':'کاوه‌نگار').'</h3><p>فعال‌سازی ارسال واقعی نیازمند تنظیم کلید و قالب‌ها روی سرور است. موبایل مدیر: '.e($user['mobile']).'</p>';form('sms');echo '<select name="sms">';foreach(['test'=>'آزمایشی','kave'=>'کاوه‌نگار'] as $k=>$label)if($mode!=='production'||$k!=='test')echo '<option value="'.$k.'" '.(setting('sms')===$k?'selected':'').'>'.$label.'</option>';echo '</select>';btn('ذخیره روش ارسال');echo '<h3>آخرین ارسال‌ها</h3>';foreach(sql('SELECT * FROM sms_logs ORDER BY id DESC LIMIT 20') as $r)echo '<p>'.num($r['contract_id']).' • '.e($r['mobile']).' • '.e($r['mode']).' • '.date('Y-m-d H:i',$r['sent']).'</p>';echo '</section>';break;
case 'detail':require __DIR__.'/detail.php';break;
default:check(false);
}?>
</main></body></html>
