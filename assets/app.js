const $=s=>document.querySelector(s);
window.lucide?.createIcons();
$('#menu')?.addEventListener('click',()=>$('nav').classList.toggle('show'));
$('#print')?.addEventListener('click',()=>window.print());
$('#back')?.addEventListener('click',()=>history.back());
for(const button of document.querySelectorAll('.copy')) button.onclick=async()=>{
 try{await navigator.clipboard.writeText(button.dataset.link);button.textContent='کپی شد';}
 catch{prompt('لینک را کپی کنید',button.dataset.link);}
};
const agree=$('[name=agree]');
if(agree){const sync=()=>$('#request').disabled=!agree.checked;agree.onchange=sync;sync();}
const body=$('[name=body]');
$('#templates')?.addEventListener('change',e=>{if(e.target.value)body.value=e.target.value;});
for(const button of document.querySelectorAll('[data-add]'))button.onclick=()=>{
 const word=button.dataset.add;
 const n=1+body.value.split('\n').filter(l=>l.trim().startsWith(word)).length;
 body.value+=(body.value?'\n':'')+word+' '+n.toLocaleString('fa-IR')+' ـ ';body.focus();body.scrollTop=body.scrollHeight;
};
$('#erase')?.addEventListener('click',()=>{
 const a=body.value.slice(0,body.selectionStart).lastIndexOf('\n')+1,b=body.value.indexOf('\n',body.selectionEnd);
 body.setRangeText('',a,b<0?body.value.length:b+1,'start');body.focus();
});
const canvas=$('canvas');
if(canvas){
 const upload=$('[name=upload]'),preview=$('#preview');
 const ratio=Math.min(2,window.devicePixelRatio||1);
 canvas.width=Math.floor(canvas.clientWidth*ratio);canvas.height=Math.floor(canvas.clientHeight*ratio);canvas.getContext('2d').scale(ratio,ratio);
 const pad=new SignaturePad(canvas,{penColor:'#102852',minWidth:1,maxWidth:3});
 const reset=()=>{upload.value='';preview.hidden=true;if(preview.src)URL.revokeObjectURL(preview.src);preview.removeAttribute('src');};
 $('#remove').onclick=reset;$('#clear').onclick=()=>pad.clear();pad.addEventListener('beginStroke',reset);
 upload.onchange=()=>{const f=upload.files[0];if(!f)return reset();if(!['image/png','image/jpeg'].includes(f.type)||f.size>1500000){reset();alert('تصویر مجاز نیست.');return;}pad.clear();preview.src=URL.createObjectURL(f);preview.hidden=false;};
 upload.form.onsubmit=e=>{if(!upload.files.length){if(pad.isEmpty()){e.preventDefault();alert('ابتدا امضا کنید.');return;}$('[name=drawing]').value=pad.toDataURL();}};
}
$('#compare')?.addEventListener('change',async e=>{
 const file=e.target.files[0];if(!file)return;
 const hash=await crypto.subtle.digest('SHA-256',await file.arrayBuffer());
 const hex=Array.from(new Uint8Array(hash),x=>x.toString(16).padStart(2,'0')).join('');
 $('#match').textContent=hex===$('#digest').textContent?'فایل با نسخه ثبت‌شده مطابقت دارد.':'فایل با نسخه اصلی یکسان نیست.';
});
