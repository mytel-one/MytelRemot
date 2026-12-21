<div align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="branding/svg/mytel-remote-lockup-dark.svg">
    <img src="branding/svg/mytel-remote-lockup-light.svg" alt="MyTel Remote" width="360">
  </picture>

**دسکتاپ از راه دور و پشتیبانی از راه دور، روی سرورهای خودتان، به فارسی و به انگلیسی.**
**Remote desktop and remote support on your own servers, in Persian and in English.**

[![Release](https://img.shields.io/github/v/release/mytel-one/MytelRemot?label=release)](https://github.com/mytel-one/MytelRemot/releases/latest)
[![License](https://img.shields.io/badge/license-AGPL--3.0-blue)](LICENSE)

[فارسی](#فارسی) · [English](#english)

</div>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/dashboard-dark-en-1440x758.webp">
    <img src="docs/images/dashboard-light-en-1440x758.webp" alt="The Overview page of the console in English" width="100%">
  </picture>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/dashboard-dark-fa-1440x758.webp">
    <img src="docs/images/dashboard-light-fa-1440x758.webp" alt="The Overview page of the console in Persian" width="49.4%">
  </picture>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/devices-dark-en-1440x758.webp">
    <img src="docs/images/devices-light-en-1440x758.webp" alt="The Devices page of the console in English" width="49.4%">
  </picture>
</p>

<p align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/devices-dark-fa-1440x758.webp">
    <img src="docs/images/devices-light-fa-1440x758.webp" alt="The Devices page of the console in Persian" width="49.4%">
  </picture>
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="docs/images/login-dark-fa-1440x844.webp">
    <img src="docs/images/login-light-fa-1440x844.webp" alt="The sign-in page in Persian" width="49.4%">
  </picture>
</p>

*عکس‌ها از کنسولی گرفته شده که برای توسعه روی یک ماشین محلی نصب شده است؛ چیزی که نشان می‌دهند داده‌های نمایشیِ همان نمونه است. هر عکس در دو تمِ تاریک و روشن وجود دارد. — The pictures were taken from a console installed for development on a local machine; what they show is its demonstration data. Each of them exists in a dark and in a light theme.*

---

<div dir="rtl">

## فارسی

مای‌تل ریموت یک سکوی خودمیزبان برای دسکتاپ از راه دور و پشتیبانی از راه دور است، با برند **MyTel.one**.
همه‌چیز روی سرور خودتان اجرا می‌شود: کنسول وب، سرورهای شناسه و رله و کلاینت مرورگر.
دستگاه‌ها، دفترچه‌های آدرس و گزارش‌ها روی ماشین خودتان می‌مانند.

> 💡 **نسخهٔ ۱٫۰٫۲ منتشر شده است.** هر دو دستور نصبِ تک‌خطی از همین نسخه پاسخ می‌دهند و تصویر همین
> نسخه روی داکرهاب است. پیش از استفادهٔ تولیدی،
> [محدودیت‌های شناخته‌شده](docs/KNOWN_LIMITATIONS.md) را بخوانید.

- 🌐 وب‌سایت: <https://mytel.one>
- 📧 ایمیل: <mailto:info@mytel.one>
- 📞 تلفن: <span dir="ltr">021-91018746</span>
- 📸 اینستاگرام: <https://www.instagram.com/mytel.one/>
- 🖥️ سرویس رسمی: <https://remot.mytel.one>
- 🚀 انتشارها: <https://github.com/mytel-one/MytelRemot/releases>
- 🗣️ زبان‌ها: فارسی و انگلیسی

### 🧭 در این صفحه

- [🚀 شروع سریع](#-شروع-سریع)
- [📦 پیش‌نیازها](#-پیش‌نیازها)
- [🐳 نصب با داکر در یک خط](#-نصب-با-داکر-در-یک-خط)
- [🔧 نخست داکر، سپس مای‌تل ریموت](#-نخست-داکر-سپس-مای‌تل-ریموت)
- [🧩 راه دستی با Compose](#-راه-دستی-با-compose)
- [🧱 نصب بدون داکر در یک خط](#-نصب-بدون-داکر-در-یک-خط)
- [🔄 به‌روزرسانی و بازگشت](#-به‌روزرسانی-و-بازگشت)
- [🔐 HTTPS با نام خودتان](#-https-با-نام-خودتان)
- [🧯 عیب‌یابی](#-عیب‌یابی)
- [✨ امکانات](#-امکانات)
- [📚 راهنماها](#-راهنماها)
- [📄 مجوز و قدردانی](#-مجوز-و-قدردانی)

### 🚀 شروع سریع

سه راه نصب دارید و هر سه با یک دستور شروع می‌شوند:

| راه | مناسب برای | یادداشت |
|---|---|---|
| 🐳 **داکر در یک خط** | بیشتر سرورها | نصاب، داکر را هم خودش نصب می‌کند |
| 🔧 **نخست داکر، سپس مای‌تل ریموت** | وقتی می‌خواهید داکر را خودتان بگذارید | دو دستور پشت سر هم |
| 🧱 **بدون داکر در یک خط** | سروری که داکر نمی‌خواهد | سرویس‌های systemd، بدون کانتینر |

هر دو دستورِ تک‌خطی، نصب‌کنندهٔ نسخهٔ ۱٫۰٫۲ را همراه با جمع‌آزمایی منتشرشده‌اش دانلود می‌کنند و اگر
این دو با هم نخوانند از اجرا سر باز می‌زنند.

### 📦 پیش‌نیازها

- 🐧 اوبونتو ۲۲٫۰۴، ۲۴٫۰۴ یا ۲۶٫۰۴، یا دبیان ۱۲ یا ۱۳
- ⚙️ پردازندهٔ x86-64 یا arm64
- 💾 دو پردازنده، ۱ گیگابایت رم (۲ گیگابایت جا برای MariaDB و نشست‌های همزمانِ بیشتر می‌دهد) و
  ۱۰ گیگابایت جای خالی دیسک
- 👤 دسترسی ریشه (sudo) و دسترسی به اینترنت
- 🔌 آزاد بودن این پورت‌ها روی سرور:

| پورت | کاربرد |
|---|---|
| TCP ۸۰۸۰ | کنسول وب (با HTTPS داخلی، پورت‌های ۸۰ و ۴۴۳ به‌جای آن) |
| TCP ۲۱۱۱۵ تا ۲۱۱۱۹ | سرور شناسه، رله و جفت WebSocket کلاینت وب |
| UDP ۲۱۱۱۶ | ثبت‌نام و ملاقات دستگاه‌ها |

چیز دیگری لازم نیست نصب شود: نه سرور پایگاه‌داده، نه وب‌سرور، نه PHP.

### 🐳 نصب با داکر در یک خط

<div dir="ltr">

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap.sh | sudo sh
```

</div>

این دستور همه‌چیز را انجام می‌دهد؛ **اگر داکر روی سرور نباشد، خودِ نصاب Docker Engine و افزونهٔ
Compose را نصب می‌کند** و بعد ادامه می‌دهد. کارهایی که باید بکنید:

۱. **نام را به سرور بدهید.** اگر برای کنسول نام دامنه دارید (مثلاً <code dir="ltr">remote.example.com</code>)،
   نشانی آن را در تنظیمات نام دامنه بگذارید. بدون نام هم کنسول روی نشانی سرور پاسخ می‌دهد.

۲. **دستور تک‌خطی بالا را** با دسترسی ریشه اجرا کنید.

۳. **به پرسش‌ها پاسخ دهید:** نام، TLS، مدیر، پایگاه‌داده، پورت‌ها و پوشهٔ داده. مقدارهای پیش‌فرضِ
   پایگاه‌داده، پورت‌ها و پوشهٔ داده برای شروع درست است. اگر نام دارید، TLS داخلی را انتخاب کنید تا
   گواهی خودکار گرفته و تمدید شود.

۴. **گذرواژهٔ مدیر را نگه دارید.** این گذرواژه ساخته می‌شود و فقط یک‌بار، در پایان، نمایش داده
   می‌شود. اگر بعداً گم شد، روی سرور این فرمان را اجرا کنید تا گذرواژهٔ تازه بگذارید:

<div dir="ltr">

```sh
sudo mytel-remote reset-password
```

</div>

۵. **نشانی‌ای را که نصب‌کننده چاپ کرد** در مرورگر باز کنید و با حساب مدیر وارد شوید.

۶. **نصب را بررسی کنید و پشتیبان روزانه را روشن کنید:**

<div dir="ltr">

```sh
mytel-remote status
mytel-remote doctor
mytel-remote backup --schedule
```

</div>

### 🔧 نخست داکر، سپس مای‌تل ریموت

اگر ترجیح می‌دهید داکر را پیش از نصبِ محصول، خودتان روی سرور بگذارید، دو دستور پشت سر هم کافی است.
نخست داکر را با راهنمای رسمی خودش نصب کنید:

<div dir="ltr">

```sh
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
```

</div>

سپس همان یک خطِ نصب مای‌تل ریموت را بزنید؛ نصاب، داکرِ موجود را می‌بیند و از همان‌جا ادامه می‌دهد:

<div dir="ltr">

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap.sh | sudo sh
```

</div>

> ⚠️ مستند رسمی داکر می‌گوید این راه برای آزمایش و توسعه طراحی شده و برای محیط تولید، نصب از
> [مخزن رسمی داکر](https://docs.docker.com/engine/install/) را توصیه می‌کند؛ روی همان صفحه برای هر
> توزیع، دستورهای دقیق آمده است.

#### 🧩 راه دستی با Compose

این راه نصب‌کننده نمی‌خواهد، اما به موتور داکر و افزونهٔ Compose آن نیاز دارد.

۱. **یک پوشه بسازید و دو فایل را در آن دانلود کنید:**

<div dir="ltr">

```sh
mkdir mytel-remote && cd mytel-remote
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.yml
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/.env.example
cp .env.example .env
chmod 600 .env
```

</div>

۲. **فایل <code dir="ltr">.env</code> را ویرایش کنید** و سه مقدار را بگذارید:

<div dir="ltr">

```sh
MYTEL_REMOTE_IMAGE=dashsaman/mytel-remote:1.0.5
MYTEL_REMOTE_ADMIN_USERNAME=admin
MYTEL_REMOTE_ADMIN_PASSWORD=a-password-of-your-own
```

</div>

نسخهٔ ۱٫۰٫۲ همان انتشار منتشرشده است. برچسب <code dir="ltr">main</code> تصویر شاخهٔ اصلی است که با هر
پوش ساخته می‌شود و انتشار نیست.

گذرواژه دست‌کم ۱۲ نویسه دارد و در آن حرف بزرگ، حرف کوچک و عدد باشد؛ فاصله، گیومه، <code dir="ltr">#</code>
و <code dir="ltr">$</code> در آن نباشد، چون نوشتن درستشان در این فایل سخت است. این دستور یک گذرواژهٔ
سازگار با این قاعده می‌سازد:

<div dir="ltr">

```sh
(tr -dc 'a-z' </dev/urandom | head -c 10; tr -dc 'A-Z' </dev/urandom | head -c 3; \
   tr -dc '0-9' </dev/urandom | head -c 3) | tr -d '\n'; echo
```

</div>

حساب مدیر فقط وقتی ساخته می‌شود که هنوز مدیری وجود ندارد، و فقط با گذرواژه‌ای که با این قاعده سازگار
باشد؛ هیچ حسابی با گذرواژهٔ از پیش تعیین‌شده وجود ندارد. اگر گذرواژه سازگار نبود، یک گذرواژهٔ سازگار
در همین فایل بگذارید و دوباره راه‌اندازی کنید:

<div dir="ltr">

```sh
docker compose up -d
```

</div>

۳. **راه‌اندازی کنید و صبر کنید تا وضعیت <code dir="ltr">healthy</code> شود:**

<div dir="ltr">

```sh
docker compose up -d
docker compose ps
```

</div>

۴. نشانی سرور را همراه با پورت ۸۰۸۰ در مرورگر باز کنید (مثلاً
   <code dir="ltr">http://192.0.2.10:8080</code>) و وارد شوید.

در این راه فرمان <code dir="ltr">mytel-remote</code> وجود ندارد: <code dir="ltr">docker compose</code>
در همان پوشه سرویس‌ها را متوقف و دوباره راه می‌اندازد، و پشتیبان‌گیری با دست انجام می‌شود
([BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md)).

### 🧱 نصب بدون داکر در یک خط

برای سروری که داکر را نمی‌خواهید یا روی آن در دسترس نیست. یک دستور کافی است و هیچ چیزی در سیستم نصب
نمی‌شود: نه داکر، نه PHP، نه وب‌سرور، نه سرور پایگاه‌داده. نرم‌افزارِ محصول در یک بسته می‌آید و با یک
کاربر مخصوص خودش، به‌شکل سرویس‌های systemd و از مسیر
<code dir="ltr">/opt/mytel-remote-native</code> اجرا می‌شود. تنها استثنا logrotate است: اگر ماشین آن
را نداشته باشد، نصاب همین یک بسته را با مدیر بستهٔ خود سیستم نصب می‌کند.

<div dir="ltr">

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap-native.sh | sudo sh
```

</div>

۱. **دستور تک‌خطی بالا را** با دسترسی ریشه اجرا کنید. نصب‌کننده پیش از هر کاری نشان می‌دهد چه کار
   خواهد کرد و تأیید می‌خواهد.

۲. **به پرسش‌ها پاسخ دهید:** نام (خالی بگذارید تا کنسول فقط با نشانی سرور در دسترس باشد)، TLS (اگر
   نام دارید TLS داخلی را انتخاب کنید تا گواهی خودکار گرفته و تمدید شود)، مدیر و پورت کنسول.

۳. **گذرواژهٔ مدیر را نگه دارید.** اگر بعداً گم شد:

<div dir="ltr">

```sh
sudo mytel-remote-native reset-password
```

</div>

۴. **نشانی‌ای را که نصب‌کننده چاپ کرد** در مرورگر باز کنید و با حساب مدیر وارد شوید.

۵. **نصب را بررسی کنید:**

<div dir="ltr">

```sh
mytel-remote-native status
mytel-remote-native doctor
```

</div>

فرمان این راه <code dir="ltr">mytel-remote-native</code> است (در راه داکر
<code dir="ltr">mytel-remote</code>) و همان کارها را می‌کند: پشتیبان، به‌روزرسانی، بازگشت و برداشتنِ
نصب. پایگاه‌دادهٔ این راه SQLite است و هر دو راه روی یک ماشین نمی‌گنجند. همهٔ گزینه‌ها، جای فایل‌ها روی
دیسک، و آنچه آزمون شده و آنچه نه، در [INSTALL_NATIVE.md](docs/INSTALL_NATIVE.md) آمده است.

### 🔄 به‌روزرسانی و بازگشت

با فرمان نصب‌شده روی سرور، به‌روزرسانی و بازگشت هر دو یک فرمان اند. پیش از هر تغییر، خودِ فرمان یک
پشتیبان می‌گیرد. به‌جای ۱٫۰٫۳ شمارهٔ نسخهٔ تازه را بگذارید:

<div dir="ltr">

```sh
sudo mytel-remote update --version 1.0.6   # the Docker way
sudo mytel-remote rollback                  # back to the previous image
```

</div>

در راه بدون داکر همان فرمان‌ها با <code dir="ltr">mytel-remote-native</code> اجرا می‌شود:

<div dir="ltr">

```sh
sudo mytel-remote-native update --version 1.0.6
sudo mytel-remote-native rollback
```

</div>

همهٔ راه‌ها — به‌روزرسانی با نشانی تصویر، بازگردانی پشتیبان، به‌روزرسانی راه Compose — در
[UPGRADE_ROLLBACK.md](docs/UPGRADE_ROLLBACK.md) آمده است.

### 🔐 HTTPS با نام خودتان

با نصاب (هر دو راه): در پرسش‌ها نام دامنه را بدهید و TLS داخلی را انتخاب کنید. گواهی از Let's Encrypt
گفته می‌شود و خودکار تمدید می‌شود؛ کنسول روی پورت‌های ۸۰ و ۴۴۳ پاسخ می‌دهد. نام باید به سرور اشاره
کند و پورت‌های ۸۰ و ۴۴۳ باید از اینترنت به آن برسند.

در راه دستی Compose، دو فایل دیگر را کنار بقیه دانلود کنید، در <code dir="ltr">.env</code> مقدار
<code dir="ltr">MYTEL_REMOTE_DOMAIN</code> را برابر نام و <code dir="ltr">MYTEL_REMOTE_TLS</code> را
برابر <code dir="ltr">builtin</code> بگذارید و با هر دو فایل راه‌اندازی کنید:

<div dir="ltr">

```sh
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.tls.yml
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/Caddyfile
docker compose -f compose.yml -f compose.tls.yml up -d
```

</div>

پروکسی معکوس خودتان، پورت‌ها و جزئیات شبکه: [NETWORKING.md](docs/NETWORKING.md).

### 🧯 عیب‌یابی

- **گذرواژهٔ مدیر پذیرفته نشد.** گذرواژه دست‌کم ۱۲ نویسه دارد و حرف بزرگ، حرف کوچک و عدد می‌خواهد؛
  فاصله، گیومه، <code dir="ltr">#</code> و <code dir="ltr">$</code> هم نباشد. با دستورِ ساختنِ
  گذرواژه در بالا یکی بسازید. اگر حساب ساخته شده و گذرواژه گم شده:
  <code dir="ltr">sudo mytel-remote reset-password</code> (در راه بدون داکر:
  <code dir="ltr">sudo mytel-remote-native reset-password</code>).
- **پورت اشغال است.** نصاب پیش از نصب پورت‌ها را می‌بیند و اگر یکی آزاد نباشد، می‌ایستد. سرویس دیگری
  را از آن پورت بردارید یا در پرسش‌های نصاب پورت دیگری بدهید.
- **فایروال.** پورت‌های جدول پیش‌نیازها را روی فایروال سرور و هر دستگاهی که جلوی آن است باز کنید؛
  در راه HTTPS داخلی، ۸۰ و ۴۴۳ هم لازم است. جزئیات: [NETWORKING.md](docs/NETWORKING.md).
- **صفحه باز نمی‌شود.** روی سرور <code dir="ltr">mytel-remote status</code> و
  <code dir="ltr">mytel-remote doctor</code> را اجرا کنید؛ وضعیت همه‌چیز و علت را می‌گوید. گزارش‌ها
  با <code dir="ltr">mytel-remote logs</code> است.
- کدهای خروج نصاب و کارهایی که وقتی نصب نیمه‌کاره ماند باید انجام شود:
  [INSTALLATION.md](docs/INSTALLATION.md).

### ✨ امکانات

- 🗣️ **دوزبانه از پایه:** همهٔ صفحه‌ها، پیام‌ها و ایمیل‌های کنسول به فارسی و به انگلیسی. صفحه‌های
  فارسی راست‌به‌چپ هستند و با قلم فارسی نوشته می‌شوند.
- 🌗 **تم روشن و تاریک** که برای هر حساب نگه داشته می‌شود.
- 🌐 **کلاینت وب:** بدون نصب هیچ چیزی از مرورگر به دستگاه وصل شوید، یا صفحهٔ دستگاه را با یک لینک
  به اشتراک بگذارید.
- 💻 **کلاینت بومی** برای ویندوز، لینوکس و اندروید (هنوز منتشر نشده).
- 📇 **دفترچه‌های آدرس** با برچسب و قاعده: شناسه و گذرواژهٔ هر دستگاه در یک جا، برای
  به‌اشتراک‌گذاری با تیم.
- 🧭 **راهبردها:** مجموعه‌ای از تنظیمات کلاینت (مجوزها و مقدارهای پیش‌فرض) که سرور به دستگاه‌ها
  می‌فرستد تا ناوگان همان‌طور که تنظیم شده بماند.
- 🏢 **سازمان‌ها، تیم‌ها، بخش‌ها و مشتریان:** هر سازمان فقط دستگاه‌ها، کاربران و دفترچه‌های آدرس
  خودش را می‌بیند.
- 🛡️ **نقش‌ها و مجوزها، تأیید هویت دومرحله‌ای** (کد از برنامهٔ تأییدگر، همراه با کدهای بازیابی)
  **و ورود واحد** با یک فراهم‌کنندهٔ OpenID Connect.
- 🔑 **توکن‌های API** با محدودهٔ خودشان، و **وب‌هوک‌ها**.
- 📜 **گزارش‌ها:** اتصال‌ها، انتقال فایل‌ها، هشدارها، ورودها و هر تغییری که در کنسول داده می‌شود.
- 💾 **پشتیبان‌گیری** روزانه و خودکار، با امکان رمزگذاری؛ روی همان سرور، یا روی فضای سازگار با S3
  و فضای FTP.
- ⌨️ **یک فرمان** برای کارهای روزانه: <code dir="ltr">mytel-remote status</code>،
  <code dir="ltr">doctor</code>، <code dir="ltr">backup</code>، <code dir="ltr">update</code> و
  <code dir="ltr">rollback</code>.

### 📚 راهنماها

- 🛠️ [راهنمای نصب](docs/INSTALLATION.md): همهٔ گزینه‌های نصب‌کننده، کدهای خروج، و کارهایی که وقتی
  چیزی درست پیش نمی‌رود باید انجام شود
- 🖥️ [نصب بدون داکر](docs/INSTALL_NATIVE.md): همین محصول روی سروری با systemd
- 🚢 [استقرار](docs/DEPLOYMENT.md): تصویر، گونه‌های نصب (MariaDB، TLS داخلی، سرورهای خودتان)،
  سرور کوچک
- 🌐 [شبکه](docs/NETWORKING.md): پورت‌ها، فایروال، پروکسی معکوس و HTTPS
- 💾 [پشتیبان‌گیری و بازگردانی](docs/BACKUP_RESTORE.md)
- 🔄 [به‌روزرسانی و بازگشت](docs/UPGRADE_ROLLBACK.md)
- 🔌 [رابط برنامه‌نویسی](docs/API.md) با REST
- 💻 [کلاینت‌ها](docs/CLIENTS.md)
- 📈 [وضعیت پروژه](docs/PROJECT_STATUS.md)، [محدودیت‌های شناخته‌شده](docs/KNOWN_LIMITATIONS.md)،
  [دفتر نقص‌ها](docs/DEFECT_REGISTER.md)

### 📄 مجوز و قدردانی

مای‌تل ریموت نرم‌افزار آزاد است و با مجوز **GNU Affero General Public License نسخهٔ ۳** منتشر می‌شود؛
متن مجوز در فایل [LICENSE](LICENSE) آمده است. این محصول اجزای نرم‌افزار آزادی دارد که دیگران با همین
مجوز منتشر کرده‌اند؛ اعلان‌های حق نسخه‌برداری و ارجاع به سازندگان آن‌ها در
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) حفظ شده است. فهرست همهٔ اجزا و مجوز هرکدام در
[licenses/INVENTORY.md](licenses/INVENTORY.md) و الزامات آن‌ها در [LICENSING.md](docs/LICENSING.md)
آمده است.

نسخهٔ ۱٫۰٫۲ از همین مخزن، در کامیتِ برچسب
[v1.0.5](https://github.com/mytel-one/MytelRemot/releases/tag/v1.0.5)، منتشر شده است؛ متن منبعِ
متناظر آن همین کامیت است، همراه با نسخه‌های ثابت‌شدهٔ اجزا، و از بخش «درباره» در کنسول و
[صفحهٔ انتشارها](https://github.com/mytel-one/MytelRemot/releases) به آن پیوند داده می‌شود. تصویر
کانتینری با برچسب <code dir="ltr">main</code> ساختِ روزِ شاخهٔ اصلی است و توزیع یک نسخه به‌شمار
نمی‌آید.

[↑ بازگشت به بالا](#فارسی)

</div>

---

## English

MyTel Remote is a self-hosted remote desktop and remote support platform under the **MyTel.one** brand.
Everything runs on your own server: the web console, the ID and relay servers and the browser client.
Devices, address books and logs stay on your machine.

> 💡 **Release 1.0.5 is published.** Both one-line installers below answer from it, and the image of
> that version is on Docker Hub. Before a production use, read the
> [known limitations](docs/KNOWN_LIMITATIONS.md).

- 🌐 Website: <https://mytel.one>
- 📧 E-mail: <mailto:info@mytel.one>
- 📞 Phone: <span dir="ltr">021-91018746</span>
- 📸 Instagram: <https://www.instagram.com/mytel.one/>
- 🖥️ Official service: <https://remot.mytel.one>
- 🚀 Releases: <https://github.com/mytel-one/MytelRemot/releases>
- 🗣️ Languages: Persian (fa-IR) and English (en-US)

### 🧭 On this page

- [🚀 Quick start](#-quick-start)
- [📦 What the server needs](#-what-the-server-needs)
- [🐳 Install with Docker, one line](#-install-with-docker-one-line)
- [🔧 First Docker, then MyTel Remote](#-first-docker-then-mytel-remote)
- [🧩 Manual way with Compose](#-manual-way-with-compose)
- [🧱 Install without Docker, one line](#-install-without-docker-one-line)
- [🔄 Update and rollback](#-update-and-rollback)
- [🔐 HTTPS with your own name](#-https-with-your-own-name)
- [🧯 Troubleshooting](#-troubleshooting)
- [✨ Features](#-features)
- [📚 Documentation](#-documentation)
- [📄 License and acknowledgements](#-license-and-acknowledgements)

### 🚀 Quick start

There are three ways to install, and each starts with one command:

| Way | Good for | Note |
|---|---|---|
| 🐳 **Docker, one line** | most servers | the installer installs Docker itself |
| 🔧 **First Docker, then MyTel Remote** | when you want to put Docker on the server yourself | two commands, one after the other |
| 🧱 **Without Docker, one line** | a server that does not want Docker | systemd services, no container |

Both one-line commands download the installer of version 1.0.5 together with its published checksum,
and refuse to run when the two do not match.

### 📦 What the server needs

- 🐧 Ubuntu 22.04, 24.04 or 26.04, or Debian 12 or 13
- ⚙️ x86-64 or arm64
- 💾 2 processors, 1 GiB of memory (2 GiB gives room for MariaDB and more simultaneous sessions) and
  10 GB of free disk
- 👤 Root access (`sudo`) and access to the Internet
- 🔌 These ports free on the host:

| Port | Used for |
|---|---|
| TCP 8080 | the web console (80 and 443 instead, when HTTPS is built in) |
| TCP 21115 to 21119 | the ID server, the relay, and the WebSocket pair of the browser client |
| UDP 21116 | device registration and rendezvous |

Nothing else has to be installed: no database server, no web server, no PHP.

### 🐳 Install with Docker, one line

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap.sh | sudo sh
```

This one line does everything; **when the server has no Docker, the installer installs Docker Engine
and its Compose plugin itself**, and goes on. What you do:

1. **Point the name at the server.** If you have a domain name for the console (for example
   `remote.example.com`), create its address record. Without a name, the console answers on the
   address of the server.
2. **Run the one line above**, as root.
3. **Answer the questions**: the name, TLS, the administrator, the database, the ports and the data
   directory. The defaults of the database, the ports and the data directory are right to start with.
   With a name, choose the built-in TLS: a certificate is obtained and renewed for you.
4. **Keep the administrator password.** It is generated and shown once, at the end. If it is lost
   later, set a new one on the server:

   ```sh
   sudo mytel-remote reset-password
   ```

5. **Open the address the installer printed** and sign in as the administrator.
6. **Check the installation and turn on the daily backup:**

   ```sh
   mytel-remote status
   mytel-remote doctor
   mytel-remote backup --schedule
   ```

### 🔧 First Docker, then MyTel Remote

If you prefer to put Docker on the server yourself, before the product, two commands one after the
other are enough. First install Docker, the official way of Docker:

```sh
curl -fsSL https://get.docker.com -o get-docker.sh
sudo sh get-docker.sh
```

Then run the same one line of MyTel Remote; the installer sees the Docker that is there and continues
from it:

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap.sh | sudo sh
```

> ⚠️ Docker's own documentation says this way is meant for testing and development, and for
> production recommends the install from
> [Docker's official repository](https://docs.docker.com/engine/install/); that page has the exact
> commands for every distribution.

#### 🧩 Manual way with Compose

This way needs no installer, but it needs Docker Engine with its Compose plugin.

1. **Make a folder and download two files into it:**

   ```sh
   mkdir mytel-remote && cd mytel-remote
   curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.yml
   curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/.env.example
   cp .env.example .env
   chmod 600 .env
   ```

2. **Edit `.env`** and set three values:

   ```sh
   MYTEL_REMOTE_IMAGE=dashsaman/mytel-remote:1.0.5
   MYTEL_REMOTE_ADMIN_USERNAME=admin
   MYTEL_REMOTE_ADMIN_PASSWORD=a-password-of-your-own
   ```

   `1.0.5` is the published release. `main` is the image of the default branch, built at every push
   and not a release.

   The password has at least 12 characters, with an upper-case letter, a lower-case letter and a
   number, and no spaces, quotes, `#` or `$` (they are hard to store safely in this file). This line
   makes one that fits:

   ```sh
   (tr -dc 'a-z' </dev/urandom | head -c 10; tr -dc 'A-Z' </dev/urandom | head -c 3; \
      tr -dc '0-9' </dev/urandom | head -c 3) | tr -d '\n'; echo
   ```

   An administrator is created only while none exists yet, and only from a password that fits; no
   account with a built-in password ever exists. If the password did not fit, put a fitting one in
   the file and start again:

   ```sh
   docker compose up -d
   ```

3. **Start, and wait for `healthy`:**

   ```sh
   docker compose up -d
   docker compose ps
   ```

4. **Open the address of the server with port 8080** in a browser (for example
   `http://192.0.2.10:8080`) and sign in.

In this way there is no `mytel-remote` command: `docker compose`, run in that folder, stops and
starts the stack, and backups are made by hand ([BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md)).

### 🧱 Install without Docker, one line

For a server where Docker is not wanted or not available. One command, and nothing is installed into
the system: no Docker, no PHP, no web server, no database server. The software of the product comes
in one bundle and runs from `/opt/mytel-remote-native` under a user of its own, as systemd services.
The only exception is logrotate: on a machine that lacks it, the installer installs that one package
with the system's package manager.

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.5/bootstrap-native.sh | sudo sh
```

1. **Run the one line above**, as root. The installer shows what it will do and asks for
   confirmation.
2. **Answer the questions**: the name (leave it empty to reach the console by the address of the
   server only), TLS (with a name, the built-in TLS is recommended: a certificate is obtained and
   renewed for you), the administrator and the port of the console.
3. **Keep the administrator password.** If it is lost later:

   ```sh
   sudo mytel-remote-native reset-password
   ```

4. **Open the address the installer printed** and sign in as the administrator.
5. **Check the installation:**

   ```sh
   mytel-remote-native status
   mytel-remote-native doctor
   ```

The command of this way is `mytel-remote-native` (with Docker it is `mytel-remote`) and it does the
same work: backups, updates, rollback, and taking the installation away. The database of this way is
SQLite, and the two ways do not fit on one machine. Every option, the places on the disk, and what
was tested and what was not: [INSTALL_NATIVE.md](docs/INSTALL_NATIVE.md).

### 🔄 Update and rollback

With the command that the installer put on the server, updating and going back are one command each.
Before every change, the command makes a backup of its own. Put the number of the new version in the
place of 1.0.6:

```sh
sudo mytel-remote update --version 1.0.6   # the Docker way
sudo mytel-remote rollback                  # back to the previous image
```

In the way without a container, the same commands are run with `mytel-remote-native`:

```sh
sudo mytel-remote-native update --version 1.0.6
sudo mytel-remote-native rollback
```

Every way — updating by image reference, restoring a backup, updating the Compose way — is in
[UPGRADE_ROLLBACK.md](docs/UPGRADE_ROLLBACK.md).

### 🔐 HTTPS with your own name

With the installer (both ways): give the domain name in the questions and choose the built-in TLS. A
certificate is obtained from Let's Encrypt and renewed for you; the console answers on ports 80 and
443. The name must point at the server, and ports 80 and 443 must reach it from the Internet.

In the manual Compose way, download two more files next to the others, set `MYTEL_REMOTE_DOMAIN` to
the name and `MYTEL_REMOTE_TLS` to `builtin` in `.env`, and start with both files:

```sh
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.tls.yml
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/Caddyfile
docker compose -f compose.yml -f compose.tls.yml up -d
```

Your own reverse proxy, the ports and the rest of the network: [NETWORKING.md](docs/NETWORKING.md).

### 🧯 Troubleshooting

- **The administrator password was refused.** It has at least 12 characters and wants an upper-case
  letter, a lower-case letter and a number; no spaces, quotes, `#` or `$`. Make one with the command
  above. If the account exists and the password is lost: `sudo mytel-remote reset-password`
  (without Docker: `sudo mytel-remote-native reset-password`).
- **A port is busy.** The installer looks at the ports before it installs and stops when one is not
  free. Take the other service off that port, or give another port in the questions of the
  installer.
- **The firewall.** Open the ports of the table above on the firewall of the server and anything in
  front of it; with built-in HTTPS, 80 and 443 are needed too. Details:
  [NETWORKING.md](docs/NETWORKING.md).
- **The page does not open.** Run `mytel-remote status` and `mytel-remote doctor` on the server; they
  say the state of everything and the reason. The logs are in `mytel-remote logs`.
- The exit codes of the installer, and what to do when an install stopped in the middle:
  [INSTALLATION.md](docs/INSTALLATION.md).

### ✨ Features

- 🗣️ **Bilingual by design**: every page, message and mail of the console in Persian and in English.
  The Persian pages are right to left and set in a Persian typeface.
- 🌗 **Light and dark themes**, remembered for each account.
- 🌐 **Browser client**: connect to a device from a browser, with nothing to install, or share a
  screen with a link.
- 💻 **Native clients** for Windows, Linux and Android (not published yet).
- 📇 **Address books** with tags and rules: the ID and the password of a device in one place, shared
  with a team.
- 🧭 **Strategies**: a set of client options (permissions and defaults) that the server pushes to
  devices, so that a fleet stays as it was set.
- 🏢 **Organizations, teams, departments and customers**: each organization sees only its own
  devices, users and address books.
- 🛡️ **Roles and permissions, two-factor authentication** (a code from an authenticator app, with
  recovery codes) **and single sign-on** with an OpenID Connect provider.
- 🔑 **API tokens** with a scope of their own, and **webhooks**.
- 📜 **Logs**: connections, file transfers, alarms, sign-ins and every change made in the console.
- 💾 **Backups** on a daily schedule, encrypted when wanted, kept on the server or copied to
  S3-compatible or FTP storage.
- ⌨️ **One command** for the everyday work: `mytel-remote status`, `doctor`, `backup`, `update`,
  `rollback`.

### 📚 Documentation

- 🛠️ [Installation](docs/INSTALLATION.md): every option of the installer, its exit codes, and what
  to do when something does not work
- 🖥️ [Installation without Docker](docs/INSTALL_NATIVE.md): the same product on a server with
  systemd
- 🚢 [Deployment](docs/DEPLOYMENT.md): the image, the variants (MariaDB, built-in TLS, own
  servers), a small host
- 🌐 [Networking](docs/NETWORKING.md): ports, firewall, reverse proxy, HTTPS
- 💾 [Backups and restore](docs/BACKUP_RESTORE.md)
- 🔄 [Update and rollback](docs/UPGRADE_ROLLBACK.md)
- 🔌 [The REST API](docs/API.md)
- 💻 [Clients](docs/CLIENTS.md)
- 📈 [Project status](docs/PROJECT_STATUS.md), [known limitations](docs/KNOWN_LIMITATIONS.md),
  [the defect register](docs/DEFECT_REGISTER.md)

### 📄 License and acknowledgements

MyTel Remote is free software under the **GNU Affero General Public License v3.0**; the text is in
[LICENSE](LICENSE). It contains free software components that others published under the same
license: their copyright notices and attribution are preserved in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md), the inventory of every component and its license is
in [licenses/INVENTORY.md](licenses/INVENTORY.md), and what it obliges is in
[docs/LICENSING.md](docs/LICENSING.md).

Release 1.0.5 is published from this repository, at the commit of the tag
[v1.0.5](https://github.com/mytel-one/MytelRemot/releases/tag/v1.0.5); its corresponding source is
that commit, together with the pinned revisions of its components, and the About box of the console
and the [releases page](https://github.com/mytel-one/MytelRemot/releases) link to it. The container
image under the tag `main` is a build of the day of the default branch, not the distribution of a
version.
