# نصب سامانه قراردادهای ایران تک سل

این نسخه برای آزمون است. در local و staging کد پیامک در خود صفحه دیده می‌شود؛ هر دارنده لینک می‌تواند متن قرارداد را ببیند و در حالت پیامک آزمایشی به جای نماینده امضا کند. فقط اطلاعات ساختگی وارد کنید. لینک، گزارش‌های وب و پشتیبان دیتابیس محرمانه‌اند. تصویر امضا و هش سند جایگزین گواهی امضای دیجیتال نیستند.

## نصب محلی با XAMPP ویندوز

۱. XAMPP با PHP 8.2 یا جدیدتر و Chrome نصب کنید. پوشه را با هر دو فایل مخفی `.htaccess` مستقیماً در `C:\xampp\htdocs\irantechcell-contract` استخراج کنید. از پوشه تودرتو اجتناب کنید. در `C:\xampp\php\php.ini` افزونه‌های `pdo_mysql`، `mbstring` و `gd` را فعال کنید. تابع `proc_open` نباید غیرفعال باشد. برای پیامک واقعی curl نیز لازم است.

۲. MySQL را شروع کنید. در phpMyAdmin یا خط فرمان MySQL روی سرور محلی یک دیتابیس **خالی و اختصاصی** بسازید:

```sql
CREATE DATABASE itc_local CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;
CREATE USER 'itc_local'@'127.0.0.1' IDENTIFIED BY 'CHANGE_DB_PASSWORD';
GRANT ALL PRIVILEGES ON itc_local.* TO 'itc_local'@'127.0.0.1';
```

رمز را پیش از اجرا تغییر دهید. نصب جداول و تریگرها خودکار است؛ SQL را دوباره وارد نکنید. برای نصب دستی فقط روی دیتابیس خالی، `private/schema.sql` را وارد و سپس setup را هم اجرا کنید.

۳. در PowerShell فرمان زیر را اجرا کنید. خروجی را به عنوان APP_KEY نگه دارید و برای هر محیط کلید جداگانه بسازید:

```powershell
C:\xampp\php\php.exe -r "echo bin2hex(random_bytes(32)), PHP_EOL;"
```

۴. فایل `C:\xampp\apache\conf\extra\itc-local.conf` را **بیرون از htdocs** بسازید. مقادیر نمونه را پیش از ذخیره جایگزین کنید. در این روش برای رمزها از حروف و ارقام تصادفی بدون فاصله استفاده کنید. مسیر Chrome را بررسی کنید. هر دستور SetEnv باید در یک خط جدا باشد.

```apache
<Directory "C:/xampp/htdocs/irantechcell-contract">
    AllowOverride All
    Require local
    SetEnv APP_ENV local
    SetEnv APP_URL http://localhost/irantechcell-contract/
    SetEnv APP_KEY YOUR_RANDOM_KEY
    SetEnv DB_HOST 127.0.0.1
    SetEnv DB_PORT 3306
    SetEnv DB_NAME itc_local
    SetEnv DB_USER itc_local
    SetEnv DB_PASS CHANGE_DB_PASSWORD
    SetEnv CHROME_PATH "C:/Program Files/Google/Chrome/Application/chrome.exe"
</Directory>
```

در پایان `C:\xampp\apache\conf\httpd.conf` یک بار این خط را اضافه کنید:

```apache
Include "C:/xampp/apache/conf/extra/itc-local.conf"
```

۵. در PowerShell برای خواندن همان تنظیمات و ساخت مدیر اولیه، کد زیر را اجرا کنید. شماره باید ۱۱ رقم انگلیسی با 09 باشد. رمز اولیه ۱۶ تا ۷۲ بایت باشد. برای حذف داده نمونه از ابتدا `SEED` را صفر بگذارید.

```powershell
cd C:\xampp\htdocs\irantechcell-contract
Get-Content C:\xampp\apache\conf\extra\itc-local.conf | ForEach-Object {
  if ($_ -match '^\s*SetEnv\s+(\w+)\s+(.+)$') {
    [Environment]::SetEnvironmentVariable($Matches[1],$Matches[2].Trim().Trim('"'),'Process')
  }
}
$env:ADMIN_MOBILE=Read-Host 'Admin mobile'
$env:ADMIN_PASSWORD=[Net.NetworkCredential]::new('',(Read-Host 'Initial admin password' -AsSecureString)).Password
$env:SEED='1'
C:\xampp\php\php.exe private\setup.php
Remove-Item Env:ADMIN_PASSWORD
```

۶. پس از پیام `Ready`، Apache را راه‌اندازی مجدد کنید. آدرس `http://localhost/irantechcell-contract/private/schema.sql` باید 403 بدهد؛ در غیر این صورت ادامه ندهید. به `http://localhost/irantechcell-contract/` بروید. با نام `admin` و رمز اولیه وارد شوید، رمز را تغییر دهید و دوباره وارد شوید. تنظیمات CLI به Apache منتقل نمی‌شوند؛ فایل conf و Include لازم‌اند. XAMPP را روی اینترنت عمومی منتشر نکنید.

## استقرار آزمایشی در Railway

۱. یک پروژه جدا از سایت اصلی بسازید. سرویس MySQL با نام `MySQL` اضافه کنید. اتصال Volume به مسیر داده MySQL (معمولاً `/var/lib/mysql`) و پشتیبان‌گیری را بررسی کنید. اطلاعات نمایندگان، تصاویر امضا و PDF در دیتابیس ذخیره می‌شوند. برای سرویس PHP نیازی به Volume نیست. نشست‌ها محلی‌اند؛ فقط یک replica اجرا کنید و پس از استقرار مجدد احتمال خروج از حساب را در نظر بگیرید.

۲. محتوای پوشه پروژه را بدون رمز واقعی در یک مخزن خصوصی قرار دهید و به عنوان سرویس دوم متصل کنید. Root Directory باید همان مسیر حاوی `Dockerfile` باشد. از سازنده Dockerfile و فرمان شروع پیش‌فرض استفاده کنید. در Networking دامنه آزمایشی Railway را با **Target Port = 80** بسازید. هیچ DNS یا دامنه اصلی را تغییر ندهید.

۳. متن `private/railway.env.example` را در Variables → Raw Editor سرویس PHP وارد کنید. این فایل خودکار خوانده نمی‌شود. `APP_URL` را به نشانی HTTPS دامنه تولیدشده تغییر دهید. اگر نام سرویس دیتابیس متفاوت است، ارجاع‌های MySQL را مطابق نام و متغیرهای واقعی سرویس تنظیم کنید؛ از اتصال خصوصی استفاده کنید. در صورت نیاز از Add Reference کمک بگیرید. برای `APP_KEY`، `STAGING_PASSWORD` و `ADMIN_PASSWORD` سه مقدار تصادفی مستقل ۶۴ کاراکتری بسازید. `ADMIN_MOBILE` را نیز جایگزین کنید. از کلید محیط محلی استفاده نکنید. تغییر APP_KEY لینک‌های قبلی را نامعتبر می‌کند. در Docker مسیر Chromium از قبل تنظیم شده است.

۴. بعد از آماده‌شدن MySQL، Deploy کنید. هنگام شروع، `php private/setup.php` اجرا می‌شود و باید `Ready` در لاگ دیده شود. کاربر نصب نیاز به مجوز ساخت جدول، ALTER و TRIGGER دارد. اگر ساخت جداول نیمه‌کاره ماند، ابتدا علت را رفع کنید؛ نصب‌کننده وجود جدول users را ملاک می‌گیرد و مهاجرت خودکار انجام نمی‌دهد. برای آزمون دوباره از دیتابیس خالی دیگری استفاده کنید. در صورت خطای مجوز تریگر MySQL، تنظیمات binary log و مجوزها را با مدیر دیتابیس بررسی کنید.

۵. صفحه اصلی بدون احراز هویت باید 401 بدهد؛ برای آن health check با انتظار 200 تعریف نکنید. در پنجره اول مرورگر نام `tester` و مقدار `STAGING_PASSWORD` را وارد کنید. سپس وارد حساب `admin` شوید و رمز را تغییر دهید. پس از نصب، `SEED=0` بگذارید و `ADMIN_PASSWORD` را از Variables حذف کنید. تغییر آن متغیر رمز مدیر موجود را عوض نمی‌کند. بررسی کنید `private/schema.sql` در دسترس نباشد. کد نماینده در staging نیز پشت همان ورودی tester است.

## آزمون تحویل و رفع اشکال

- از داشبورد یکی از سه نمونه را باز کنید یا از بخش تنظیمات مشخصات فروشگاه و قالب را ثبت و قرارداد جدید بسازید. تاریخ ورودی میلادی و ساعت به وقت تهران است.
- لینک اختصاصی را در مرورگر ناشناس باز کنید. پذیرش متن، درخواست کد، وارد کردن کد نمایشی و رسم امضا را انجام دهید. کد سه دقیقه اعتبار دارد و فاصله درخواست‌ها ۶۰ ثانیه است. پس از تأیید، ده دقیقه برای ثبت امضا فرصت دارید.
- در پنجره مدیر صفحه قرارداد را تازه کنید. کد مدیر را تأیید و تصویر PNG یا JPG حداکثر ۱٫۵ مگابایت و ۵ مگاپیکسل بارگذاری کنید. PDF را دانلود کنید. اسکن QR باید به بررسی اصالت برسد؛ همان PDF دانلودشده را انتخاب کنید. چاپ مرورگر فایل متفاوتی می‌سازد. QR نشانی localhost روی گوشی دیگر قابل استفاده نیست.
- در صورت خطای PDF مسیر Chrome، مجوز نوشتن در پوشه موقت، حافظه سرویس و proc_open را بررسی کنید. در صورت خطای 500 به گزارش خطای Apache یا لاگ Railway مراجعه کنید. در صورت خطای نشست، HTTPS، مسیر APP_URL و مجوز پوشه نشست PHP را بررسی کنید.
- برای اتصال واقعی کاوه‌نگار پس از تأیید قالب‌ها، `ALLOW_SMS=1` و مقادیر `KAVE_KEY`، `OTP_TEMPLATE` و `LINK_TEMPLATE` را در محیط بگذارید و سپس در پنل پیامک، کاوه‌نگار را انتخاب کنید. قالب‌ها باید token را به ترتیب برای کد و لینک کامل بپذیرند. این اتصال آزمایش نشده و ارسال هزینه دارد.
- پیش از استفاده عملی، آزمون بازیابی پشتیبان شامل تریگرها، کنترل دسترسی، بازبینی حقوقی و امنیتی و جداسازی کامل دامنه، کلیدها و دیتابیس را انجام دهید. Chromium کانتینر با no-sandbox اجرا می‌شود؛ ایزوله‌سازی سرویس تولید PDF را پیش از بهره‌برداری بررسی کنید. لاگ‌ها نباید query string لینک‌ها را ذخیره کنند. نسخه آزمایشی را با تغییر ساده APP_ENV به محیط عملیاتی تبدیل نکنید.
