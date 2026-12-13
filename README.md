<div align="center">
  <picture>
    <source media="(prefers-color-scheme: dark)" srcset="branding/svg/mytel-remote-lockup-dark.svg">
    <img src="branding/svg/mytel-remote-lockup-light.svg" alt="MyTel Remote" width="360">
  </picture>

**Remote desktop and remote support on your own servers, in Persian and in English.**

[English](#english) · [فارسی](#فارسی)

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

*The pictures were taken from a console installed for development on a local machine; what they show is its demonstration data. Each of them exists in a dark and in a light theme.*

## English

MyTel Remote is a self-hosted remote desktop and remote support platform under the **MyTel.one** brand.
Everything runs on your own server: in one container, or without a container on a server run by systemd.
The web console, the ID and relay servers and the browser client all run there. Devices, address books
and logs stay on your machine.

> **Status: pre-release.** No version is published yet. The image of the default branch is on Docker Hub
> under the tag `main` only, as a pre-release build, without a version tag or `latest`. The one-line
> installers of both ways answer from the first published release on; until then the Docker way below
> works. Do not use in production.

- Website: <https://mytel.one>
- Official service: <https://remot.mytel.one> (a pre-release build)
- Languages: Persian (fa-IR) and English (en-US)

### Features

- **Bilingual by design**: every page, message and mail of the console in Persian and in English. The
  Persian pages are right to left and set in a Persian typeface.
- **Light and dark themes**, remembered for each account.
- **Browser client**: connect to a device from a browser, with nothing to install, or share a screen
  with a link.
- **Native clients** for Windows, Linux and Android (not published yet).
- **Address books** with tags and rules: the ID and the password of a device in one place, shared with
  a team.
- **Strategies**: a set of client options (permissions and defaults) that the server pushes to devices,
  so that a fleet stays as it was set.
- **Organizations, teams, departments and customers**: each organization sees only its own devices,
  users and address books.
- **Roles and permissions, two-factor authentication** (a code from an authenticator app, with
  recovery codes) **and single sign-on** with an OpenID Connect provider.
- **API tokens** with a scope of their own, and **webhooks**.
- **Logs**: connections, file transfers, alarms, sign-ins and every change made in the console.
- **Backups** on a daily schedule, encrypted when wanted, kept on the server or copied to S3-compatible
  or FTP storage.
- **One command** for the everyday work: `mytel-remote status`, `doctor`, `backup`, `update`, `rollback`.

### Quick install with Docker: one line

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.2/bootstrap.sh | sudo sh
```

The command downloads the installer of version 1.0.2 with its published checksum, refuses to run when
the two do not match, and installs Docker when the server does not have it. For a server without
Docker, there is [a second way](#install-on-the-server-without-docker).

### What the server needs

- Ubuntu 22.04 or 24.04, Debian 12 or 13, on x86-64 or arm64
- 2 processors, 1 GiB of memory (2 GiB gives room for MariaDB and more simultaneous sessions),
  10 GB of free disk
- Access as root (`sudo`)
- These ports free on the host:

| Port | Used for |
|---|---|
| TCP 8080 | the web console (80 and 443 instead, when HTTPS is built in) |
| TCP 21115 to 21119 | the ID server, the relay, and the WebSocket pair of the browser client |
| UDP 21116 | registration and rendezvous |

Nothing else has to be installed: no database server, no web server, no PHP.

### Installation, step by step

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

### Install on the server without Docker

For a server where Docker is not wanted or not available. One command, and nothing is installed into
the system: no Docker, no PHP, no web server, no database server. The software of the product image
comes in one bundle and runs from `/opt/mytel-remote-native` under a user of its own, as systemd
services. It needs the same systems and ports as above (Ubuntu 22.04 or 24.04, Debian 12 or 13, x86-64
or arm64).

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.2/bootstrap-native.sh | sudo sh
```

1. **Run the one line above**, as root. The installer shows what it will do and asks for confirmation.
2. **Answer the questions**: the name (leave it empty to reach the console by the address of the server
   only), TLS (with a name, the built-in TLS is recommended: a certificate is obtained and renewed for
   you), the administrator and the port of the console.
3. **Keep the administrator password.** It is generated and shown once, at the end. If it is lost
   later, set a new one on the server:

   ```sh
   sudo mytel-remote-native reset-password
   ```

4. **Open the address the installer printed** and sign in as the administrator.
5. **Check the installation:**

   ```sh
   mytel-remote-native status
   mytel-remote-native doctor
   ```

The command here is `mytel-remote-native` (with Docker it is `mytel-remote`); it also makes backups,
updates to another version and goes back, and removes the installation. The database is SQLite. The
two ways cannot share a machine. Every option, the places on the disk, and what was tested and what was
not: [INSTALL_NATIVE.md](docs/INSTALL_NATIVE.md).

### Install with Docker

This way needs no installer. It needs Docker Engine with its Compose plugin.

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
   MYTEL_REMOTE_IMAGE=dashsaman/mytel-remote:1.0.2
   MYTEL_REMOTE_ADMIN_USERNAME=admin
   MYTEL_REMOTE_ADMIN_PASSWORD=a-password-of-your-own
   ```

   `1.0.2` is the published release. `main` is the image of the default branch, built at every
   push and not a release.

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

For HTTPS with your own name, download two more files next to the others, set two values in `.env`
(`MYTEL_REMOTE_DOMAIN` to the name and `MYTEL_REMOTE_TLS` to `builtin`), and start with both files:

   ```sh
   curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.tls.yml
   curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/Caddyfile
   docker compose -f compose.yml -f compose.tls.yml up -d
   ```

The name must point at the server, and ports 80 and 443 must reach it from the Internet; the
certificate is obtained and renewed for you. Without the installer there is no `mytel-remote`
command: `docker compose`, run in that folder, stops and starts the stack, and backups are made by
hand ([BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md)).

### Connect to a device

Sign in, open **Devices**, and choose a device: the browser client opens and asks the device for
permission, or signs in with its password when nobody is at it. The field at the top of every page
connects straight to an ID. For the native clients, see [CLIENTS.md](docs/CLIENTS.md).

### Documentation

- [Installation](docs/INSTALLATION.md): every option of the installer, its exit codes, and what to do
  when something does not work
- [Installation without Docker](docs/INSTALL_NATIVE.md): the same product on a server with systemd
- [Deployment](docs/DEPLOYMENT.md): the image, the variants (MariaDB, built-in TLS, own servers), a
  small host
- [Networking](docs/NETWORKING.md): ports, firewall, reverse proxy, HTTPS
- [Backups and restore](docs/BACKUP_RESTORE.md)
- [Update and rollback](docs/UPGRADE_ROLLBACK.md)
- [The REST API](docs/API.md)
- [Project status](docs/PROJECT_STATUS.md), [known limitations](docs/KNOWN_LIMITATIONS.md),
  [the defect register](docs/DEFECT_REGISTER.md)

### License

MyTel Remote is free software under the **GNU Affero General Public License v3.0**; the text is in
[LICENSE](LICENSE). It contains free software components that others published under the same
license: their copyright notices and attribution are preserved in
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md), the inventory of every component and its license is
in [licenses/INVENTORY.md](licenses/INVENTORY.md), and what it obliges is in
[docs/LICENSING.md](docs/LICENSING.md).

Nothing has been distributed yet. When a build is published, its corresponding source is this
repository at the tagged commit together with the pinned revisions of its components; the About box
of the console and the [releases page](https://github.com/mytel-one/MytelRemot/releases) link to it.
The container image under the tag `main` is a pre-release build of the default branch, not the
distribution of a version.

---

<div dir="rtl">

## فارسی

مای‌تل ریموت یک سکوی خودمیزبان برای دسکتاپ از راه دور و پشتیبانی از راه دور است، با برند **MyTel.one**.
همه‌چیز روی سرور خودتان اجرا می‌شود: در یک کانتینر، یا بدون کانتینر روی سروری که systemd آن را
راه می‌اندازد. کنسول وب، سرورهای شناسه و رله و کلاینت مرورگر همه همان‌جا کار می‌کنند.
دستگاه‌ها، دفترچه‌های آدرس و گزارش‌ها روی ماشین خودتان می‌مانند.

> **وضعیت: پیش از انتشار.** هنوز هیچ نسخه‌ای منتشر نشده است. تصویر شاخهٔ اصلی فقط با برچسب `main` و
> به‌عنوان یک نسخهٔ پیش از انتشار روی Docker Hub قرار دارد و برچسب شمارهٔ نسخه و برچسب `latest` ندارد.
> نصب‌کننده‌های تک‌خطی هر دو راه از اولین نسخهٔ منتشرشده به بعد پاسخ می‌دهند؛ تا آن زمان راه داکر که
> پایین آمده کار می‌کند. در محیط تولیدی استفاده نکنید.

- وب‌سایت: <https://mytel.one>
- سرویس رسمی: <https://remot.mytel.one> (نسخهٔ پیش از انتشار)
- زبان‌ها: فارسی و انگلیسی

### امکانات

- **دوزبانه از پایه:** همهٔ صفحه‌ها، پیام‌ها و ایمیل‌های کنسول به فارسی و به انگلیسی. صفحه‌های
  فارسی راست‌به‌چپ هستند و با قلم فارسی نوشته می‌شوند.
- **تم روشن و تاریک** که برای هر حساب نگه داشته می‌شود.
- **کلاینت وب:** بدون نصب هیچ چیزی از مرورگر به دستگاه وصل شوید، یا صفحهٔ دستگاه را با یک لینک
  به اشتراک بگذارید.
- **کلاینت بومی** برای ویندوز، لینوکس و اندروید (هنوز منتشر نشده).
- **دفترچه‌های آدرس** با برچسب و قاعده: شناسه و گذرواژهٔ هر دستگاه در یک جا، برای به‌اشتراک‌گذاری
  با تیم.
- **راهبردها:** مجموعه‌ای از تنظیمات کلاینت (مجوزها و مقدارهای پیش‌فرض) که سرور به دستگاه‌ها
  می‌فرستد تا ناوگان همان‌طور که تنظیم شده بماند.
- **سازمان‌ها، تیم‌ها، بخش‌ها و مشتریان:** هر سازمان فقط دستگاه‌ها، کاربران و دفترچه‌های آدرس
  خودش را می‌بیند.
- **نقش‌ها و مجوزها، تأیید هویت دومرحله‌ای** (کد از برنامهٔ تأییدگر، همراه با کدهای بازیابی) **و
  ورود واحد** با یک فراهم‌کنندهٔ OpenID Connect.
- **توکن‌های API** با محدودهٔ خودشان، و **وب‌هوک‌ها**.
- **گزارش‌ها:** اتصال‌ها، انتقال فایل‌ها، هشدارها، ورودها و هر تغییری که در کنسول داده می‌شود.
- **پشتیبان‌گیری** روزانه و خودکار، با امکان رمزگذاری؛ روی همان سرور، یا روی فضای سازگار با S3
  و فضای FTP.
- **یک فرمان** برای کارهای روزانه: `mytel-remote status`، `doctor`، `backup`، `update` و `rollback`.

### نصب سریع با داکر در یک خط

<div dir="ltr">

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.2/bootstrap.sh | sudo sh
```

</div>

این دستور نصب‌کنندهٔ نسخهٔ ۱٫۰٫۱ را همراه با جمع‌آزمایی منتشرشدهٔ آن دانلود می‌کند، اگر این دو با هم
نخوانند از اجرا سر باز می‌زند، و اگر داکر روی سرور نباشد آن را نصب می‌کند. برای سروری که داکر ندارد
هم [راه دوم](#نصب-روی-سرور-بدون-داکر) هست.

### پیش‌نیازهای سرور

- اوبونتو ۲۲٫۰۴ یا ۲۴٫۰۴، یا دبیان ۱۲ یا ۱۳، روی پردازندهٔ x86-64 یا arm64
- دو پردازنده، ۱ گیگابایت رم (۲ گیگابایت جا برای MariaDB و نشست‌های همزمان بیشتر می‌دهد) و
  ۱۰ گیگابایت جای خالی دیسک
- دسترسی ریشه (sudo)
- آزاد بودن این پورت‌ها روی سرور:
  - کنسول وب روی TCP پورت ۸۰۸۰ (با HTTPS داخلی به‌جای آن پورت‌های ۸۰ و ۴۴۳)
  - سرور شناسه، رله و جفت WebSocket کلاینت وب روی TCP پورت‌های ۲۱۱۱۵ تا ۲۱۱۹
  - ثبت‌نام و ملاقات روی UDP پورت ۲۱۱۱۶

چیز دیگری لازم نیست نصب شود: نه سرور پایگاه‌داده، نه وب‌سرور، نه PHP.

### نصب گام‌به‌گام

۱. **نام را به سرور بدهید.** اگر برای کنسول یک نام دامنه دارید (مثلاً `remote.example.com`)، نشانی
   آن را در DNS تنظیم کنید. بدون نام هم کنسول روی نشانی سرور پاسخ می‌دهد.

۲. **دستور تک‌خطی بالا را** با دسترسی ریشه اجرا کنید.

۳. **به پرسش‌ها پاسخ دهید:** نام، TLS، مدیر، پایگاه‌داده، پورت‌ها و پوشهٔ داده. مقدار پیش‌فرض
   پایگاه‌داده، پورت‌ها و پوشهٔ داده برای شروع درست است. اگر نام دارید، TLS داخلی را انتخاب کنید
   تا گواهی خودکار گرفته و تمدید شود.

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

### نصب روی سرور بدون داکر

برای سروری که داکر را نمی‌خواهید یا روی آن در دسترس نیست. یک دستور کافی است و هیچ چیزی در سیستم نصب
نمی‌شود: نه داکر، نه PHP، نه وب‌سرور، نه سرور پایگاه‌داده. نرم‌افزارِ تصویر محصول در یک بسته می‌آید و
با یک کاربر مخصوص خودش، به‌شکل سرویس‌های systemd و از مسیر `/opt/mytel-remote-native` اجرا می‌شود. به
همان سیستم‌ها و پورت‌های بالا نیاز دارد (اوبونتو ۲۲٫۰۴ یا ۲۴٫۰۴، دبیان ۱۲ یا ۱۳، پردازندهٔ x86-64 یا arm64).

<div dir="ltr">

```sh
curl -fsSL https://github.com/mytel-one/MytelRemot/releases/download/v1.0.2/bootstrap-native.sh | sudo sh
```

</div>

۱. **دستور تک‌خطی بالا را** با دسترسی ریشه اجرا کنید. نصب‌کننده پیش از هر کاری نشان می‌دهد چه کار خواهد
   کرد و تأیید می‌خواهد.

۲. **به پرسش‌ها پاسخ دهید:** نام (خالی بگذارید تا کنسول فقط با نشانی سرور در دسترس باشد)، TLS (اگر نام
   دارید TLS داخلی را انتخاب کنید تا گواهی خودکار گرفته و تمدید شود)، مدیر و پورت کنسول.

۳. **گذرواژهٔ مدیر را نگه دارید.** این گذرواژه ساخته می‌شود و فقط یک‌بار، در پایان، نمایش داده
   می‌شود. اگر بعداً گم شد، روی سرور این فرمان را اجرا کنید تا گذرواژهٔ تازه بگذارید:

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

فرمان این راه `mytel-remote-native` است (در راه داکر `mytel-remote`)؛ با آن پشتیبان می‌گیرید، به نسخهٔ
دیگری به‌روزرسانی می‌کنید یا به نسخهٔ قبل برمی‌گردید، و نصب را برمی‌دارید. پایگاه‌داده SQLite است. هر دو
راه روی یک ماشین نمی‌گنجند. همهٔ گزینه‌ها، جای فایل‌ها روی دیسک، و آنچه آزمون شده و آنچه نه در
راهنمای [INSTALL_NATIVE.md](docs/INSTALL_NATIVE.md) آمده است.

### نصب با داکر

این راه نصب‌کننده نمی‌خواهد. به موتور داکر و افزونهٔ Compose آن نیاز دارد.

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
MYTEL_REMOTE_IMAGE=dashsaman/mytel-remote:1.0.2
MYTEL_REMOTE_ADMIN_USERNAME=admin
MYTEL_REMOTE_ADMIN_PASSWORD=a-password-of-your-own
```

</div>

نسخهٔ ۱٫۰٫۱ همان انتشار منتشرشده است. برچسب <code dir="ltr">main</code> تصویر شاخهٔ اصلی است که با هر پوش
ساخته می‌شود و انتشار نیست.

گذرواژه دست‌کم ۱۲ نویسه دارد و در آن حرف بزرگ، حرف کوچک و عدد باشد؛ فاصله، گیومه، `#` و `$` در آن
نباشد، چون نوشتن درستشان در این فایل سخت است. این دستور یک گذرواژهٔ سازگار با این قاعده می‌سازد:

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

۳. **راه‌اندازی کنید و صبر کنید تا وضعیت `healthy` شود:**

<div dir="ltr">

```sh
docker compose up -d
docker compose ps
```

</div>

۴. نشانی سرور را همراه با پورت ۸۰۸۰ در مرورگر باز کنید (مثلاً `http://192.0.2.10:8080`) و وارد شوید.

برای HTTPS با نام خودتان، دو فایل دیگر را کنار بقیه دانلود کنید، در <code dir="ltr">.env</code>
مقدار `MYTEL_REMOTE_DOMAIN` را برابر نام و `MYTEL_REMOTE_TLS` را برابر `builtin` بگذارید و با هر دو
فایل راه‌اندازی کنید:

<div dir="ltr">

```sh
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/compose.tls.yml
curl -fsSLO https://raw.githubusercontent.com/mytel-one/MytelRemot/main/docker/Caddyfile
docker compose -f compose.yml -f compose.tls.yml up -d
```

</div>

نام باید به سرور اشاره کند و پورت‌های ۸۰ و ۴۴۳ باید از اینترنت به آن برسند؛ گواهی خودکار گرفته و تمدید
می‌شود. در این راه فرمان `mytel-remote` وجود ندارد: `docker compose` در همان پوشه سرویس‌ها را متوقف و
دوباره راه می‌اندازد، و پشتیبان‌گیری با دست انجام می‌شود ([BACKUP_RESTORE.md](docs/BACKUP_RESTORE.md)).

### اتصال به یک دستگاه

وارد شوید، **دستگاه‌ها** را باز کنید و یک دستگاه را انتخاب کنید: کلاینت مرورگر باز می‌شود و از دستگاه
اجازه می‌خواهد، یا وقتی کسی جلوی دستگاه نیست با گذرواژهٔ آن وارد می‌شود. کادر «شناسه دستگاه» بالای
همهٔ صفحه‌ها مستقیم به یک شناسه وصل می‌شود. برای کلاینت‌های بومی [CLIENTS.md](docs/CLIENTS.md) را
ببینید.

### مستندات

- [راهنمای نصب](docs/INSTALLATION.md): همهٔ گزینه‌های نصب‌کننده، کدهای خروج، و کارهایی که وقتی چیزی
  درست پیش نمی‌رود باید انجام شود
- [نصب بدون داکر](docs/INSTALL_NATIVE.md): همین محصول روی سروری با systemd
- [استقرار](docs/DEPLOYMENT.md): تصویر، گونه‌های نصب (MariaDB، TLS داخلی، سرورهای خودتان)، سرور
  کوچک
- [شبکه](docs/NETWORKING.md): پورت‌ها، فایروال، پروکسی معکوس و HTTPS
- [پشتیبان‌گیری و بازگردانی](docs/BACKUP_RESTORE.md)
- [به‌روزرسانی و بازگشت](docs/UPGRADE_ROLLBACK.md)
- [رابط برنامه‌نویسی](docs/API.md) با REST
- [وضعیت پروژه](docs/PROJECT_STATUS.md)، [محدودیت‌های شناخته‌شده](docs/KNOWN_LIMITATIONS.md)،
  [دفتر نقص‌ها](docs/DEFECT_REGISTER.md)

### مجوز

مای‌تل ریموت نرم‌افزار آزاد است و با مجوز **GNU Affero General Public License نسخهٔ ۳** منتشر می‌شود؛
متن مجوز در فایل [LICENSE](LICENSE) آمده است. این محصول اجزای نرم‌افزار آزادی دارد که دیگران با همین
مجوز منتشر کرده‌اند؛ اعلان‌های حق نسخه‌برداری و ارجاع به سازندگان آن‌ها در
[THIRD_PARTY_NOTICES.md](THIRD_PARTY_NOTICES.md) حفظ شده است. فهرست همهٔ اجزا و مجوز هرکدام در
[licenses/INVENTORY.md](licenses/INVENTORY.md) و الزامات آن‌ها در [docs/LICENSING.md](docs/LICENSING.md)
آمده است.

هنوز چیزی توزیع نشده است. با انتشار هر نسخه، متن منبع متناظرِ آن همین مخزن در کامیت برچسب‌خورده است،
همراه با نسخه‌های ثابت‌شدهٔ اجزا؛ از بخش «درباره» در کنسول و
[صفحهٔ انتشارها](https://github.com/mytel-one/MytelRemot/releases) به آن پیوند داده می‌شود. تصویر
کانتینری با برچسب `main` یک نسخهٔ پیش از انتشار از شاخهٔ اصلی است و توزیع یک نسخه به‌شمار نمی‌آید.

[English](#english)

</div>
