<?php
function paper($c,$printing=false){global $person,$terms,$base,$mode;
 $d=json_decode($c['snapshot'],true);$sign=[];foreach(sql('SELECT * FROM contract_signatures WHERE contract_id=?',$c['id']) as $s)$sign[$s['party']]=$s;
 ?>
 <article class="paper"><div class="row"><b>IRAN TECH CELL</b><b><?=num($c['id'])?></b></div>
 <h2>قرارداد همکاری • <?=e($d['kind'])?></h2>
 <?php if(!empty($d['demo'])||$mode!='production')echo '<strong>نسخه آزمایشی — فاقد اعتبار عملیاتی</strong>';?>
 <h3>طرف اول • فروشگاه</h3><div class="text"><?=e($d['store'])?></div>
 <h3>طرف دوم • نماینده</h3><div class="facts"><?php foreach($person as $k=>$label)if($d[$k]!=='')echo '<div>'.e($label).' : '.e($d[$k]).'</div>';?></div>
 <h3>مشخصات همکاری</h3><?php foreach($terms as $k=>$label)if($d[$k]!=='')echo '<div class="text"><b>'.$label.' : </b>'.e($d[$k]).'</div>'; ?>
 <footer><div class="row"><div>کد رهگیری<br><bdi><?=e($c['tracking'])?></bdi></div><?php if($printing)echo '<div id="qr"></div>';?></div>
 <small>تصویر امضا به‌تنهایی امضای الکترونیکی مطمئن نیست. زمان‌ها به وقت تهران است.</small>
 <div class="signs"><?php foreach(['rep'=>'نماینده','admin'=>'مدیر فروشگاه'] as $k=>$title){echo '<div><b>امضای '.$title.'</b>';if(isset($sign[$k]))echo '<img src="data:image/png;base64,'.base64_encode($sign[$k]['image']).'"><bdi>'.$sign[$k]['signed_at'].'</bdi>';else echo '<p>ثبت نشده</p>';echo '</div>';}?></div></footer></article>
 <?php
}
function cleanDir($dir){foreach(new FilesystemIterator($dir) as $f){if($f->isDir()&&!$f->isLink())cleanDir($f->getPathname());else @unlink($f->getPathname());}@rmdir($dir);}
function makePdf($c){global $base;
 $assets=dirname(__DIR__).'/assets/';$dir=sys_get_temp_dir().DIRECTORY_SEPARATOR.'itc'.bin2hex(random_bytes(12));mkdir($dir,0700);
 try{
 $css=str_replace('url(vazir.ttf)','url(data:font/ttf;base64,'.base64_encode(file_get_contents($assets.'vazir.ttf')).')',file_get_contents($assets.'style.css'));
 ob_start();paper($c,true);$body=ob_get_clean();$url=json_encode($base.'?verify='.$c['tracking'],JSON_HEX_TAG);
 $html='<!doctype html><html lang="fa" dir="rtl"><meta charset="utf-8"><style>'.$css.'</style><body>'.$body.'<script>'.file_get_contents($assets.'qr.js').'</script><script>const q=qrcode(0,"M");q.addData('.$url.');q.make();document.getElementById("qr").innerHTML=q.createSvgTag(3,12);</script></body></html>';
 file_put_contents($dir.'/doc.html',$html);$pdf=$dir.DIRECTORY_SEPARATOR.'out.pdf';
 $cmd=[envv('CHROME_PATH'),'--headless','--disable-gpu','--disable-background-networking','--disable-dev-shm-usage','--no-first-run','--no-pdf-header-footer','--user-data-dir='.$dir.DIRECTORY_SEPARATOR.'profile','--print-to-pdf='.$pdf];
 if(envv('CHROME_CONTAINER','0')==='1')$cmd[]='--no-sandbox';
 $cmd[]=(PHP_OS_FAMILY==='Windows'?'file:///':'file://').str_replace(['\\',' '],['/','%20'],$dir).'/doc.html';
 $proc=proc_open($cmd,[1=>['file',$dir.'/run.log','a'],2=>['file',$dir.'/run.log','a']],$pipes,$dir,null,['bypass_shell'=>true]);
 $deadline=time()+28;while(proc_get_status($proc)['running']){if(time()>$deadline){proc_terminate($proc);break;}usleep(100000);}proc_close($proc);
 $bytes=@file_get_contents($pdf);check($bytes&&str_starts_with($bytes,'%PDF-')&&str_contains(substr($bytes,-100),'%%EOF'),'ساخت PDF انجام نشد. مسیر مرورگر را بررسی کنید.');
 sql('INSERT INTO documents VALUES(?,?,?)',$c['id'],$bytes,hash('sha256',$bytes));audit($c['id'],'تولید PDF و ثبت هش');
 }finally{cleanDir($dir);}
}
