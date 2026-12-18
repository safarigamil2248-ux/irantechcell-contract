<?php if(!isset($c))exit; ?>
<section class="row"><?=badge($c['state'])?>
<button id="print"><i data-lucide="printer"></i>چاپ</button>
<?php if($c['state']==='final')echo '<a class="btn" href="'.e($self).'&pdf=1">دانلود PDF نهایی</a>';
if($admin){?>
<button class="copy" data-link="<?=e(linkFor($c))?>"><i data-lucide="copy"></i>کپی لینک</button>
<a href="?p=new&parent=<?=$id?>">نسخه جدید</a><a href="#events">تاریخچه</a>
<?php if($c['parent_id'])echo '<a href="?p=detail&id='.$c['parent_id'].'">نسخه قبلی</a>';
if($c['state']==='open'){form('send');btn('ارسال لینک','send');}?>
<input aria-label="لینک نماینده" dir="ltr" readonly value="<?=e(linkFor($c))?>">
<?php } if($c['state']==='cancel')echo '<p>دلیل لغو: '.e($c['reason']).'</p>';?></section>
<?php paper($c);
if($can){?>
<section id="sign"><h2><?=$public?'پذیرش و امضای نماینده':'تأیید و امضای مدیر'?></h2>
<?php if(!$active||!$otp['verified']){
 if($active){
 echo '<p>کد شش رقمی تا سه دقیقه معتبر است. حداکثر پنج تلاش مجاز است.</p>';
 if($mode!=='production'&&$smsMode==='test'&&isset($_SESSION['test'][$id]))echo '<div class="notice">شبیه‌ساز پیامک • کد آزمایشی: <b id="testcode">'.e($_SESSION['test'][$id]).'</b></div>';
 form('verify');echo '<label>کد پیامک<input name="code" inputmode="numeric" autocomplete="one-time-code" required pattern="[0-9]{6}"></label>';btn('تأیید کد','shield-check');
 }
 form('request');?>
 <label class="consent"><input type="checkbox" required name="agree" value="yes"> تمام مفاد قرارداد را مطالعه کرده‌ام و می‌پذیرم</label>
 <small>شماره مقصد: <bdi><?=e(substr($mobile,0,4).'***'.substr($mobile,-4))?></bdi> • فاصله درخواست‌ها حداقل ۶۰ ثانیه</small><br>
 <button disabled id="request"><?=$active?'ارسال مجدد':'دریافت کد تأیید'?></button></form>
 <?php }else{form('sign');?>
 <p>شماره تأیید شد. تا ۱۰ دقیقه فرصت دارید. امضا را رسم یا تصویر آن را بارگذاری کنید.</p>
 <canvas aria-label="رسم امضا"></canvas><input type="hidden" name="drawing"><button type="button" id="clear">پاک کردن امضا</button>
 <label>تصویر امضا (PNG یا JPG، حداکثر ۱٫۵ مگابایت)<input type="file" name="upload" accept="image/png,image/jpeg"></label>
 <img id="preview" hidden alt="پیش‌نمایش امضا"><button type="button" id="remove">حذف تصویر</button>
 <p>با ثبت امضا، امکان تغییر آن در این نسخه وجود ندارد.</p>
 <?php btn($public?'ثبت امضای نماینده':'تأیید نهایی و ساخت PDF','pen-line');}echo '</section>';}
if($admin){
 if(in_array($c['state'],['open','review'])){echo '<section><details><summary>رد یا لغو قرارداد</summary>';form('cancel');field('reason','علت رد یا لغو','','area');btn('لغو قطعی','ban');echo '</details></section>';}
 if($c['state']==='final')echo '<section>SHA-256<br><bdi>'.one('SELECT digest FROM documents WHERE contract_id=?',$id)['digest'].'</bdi><p><a href="?verify='.$c['tracking'].'">بررسی اصالت فایل</a></p></section>';
 echo '<section id="events"><h3>تاریخچه عملیات</h3>';foreach(sql('SELECT * FROM contract_events WHERE contract_id=? ORDER BY id DESC',$id) as $evt)echo '<div class="event"><b>'.e($evt['detail']).'</b><small><bdi>'.e($evt['happened'].' • '.$evt['actor'].' • '.$evt['ip']).'</bdi></small></div>';echo '</section>';
}
