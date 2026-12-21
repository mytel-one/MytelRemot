<?php

/*
|--------------------------------------------------------------------------
| MyTel Remote console strings (Persian)
|--------------------------------------------------------------------------
| Persian counterpart of lang/en/mytel_ui.php: same keys, same order. The
| product name arrives as :product; the upstream credit names the project
| this console derives from, as the AGPL requires.
|
*/

return [

    'meta_description' => ':product؛ کنسول دسکتاپ از راه دور و پشتیبانی خودمیزبان',

    'nav_home' => 'خانه',
    'nav_quick_connect' => 'اتصال به یک دستگاه',
    'nav_quick_connect_placeholder' => 'شناسه‌ی دستگاه',
    'nav_quick_connect_help' => 'کلاینت وب را برای این شناسه‌ی دستگاه در زبانه‌ی جدید باز می‌کند.',
    'nav_connect' => 'اتصال',
    'nav_about' => 'درباره‌ی :product',
    'nav_release_status' => 'وضعیت انتشار',
    'nav_support' => 'پشتیبانی',
    'nav_documentation' => 'مستندات',
    'nav_website' => 'وب‌سایت',

    'about_tagline' => 'دسکتاپ از راه دور و پشتیبانی، خودمیزبان، روی زیرساخت خودتان.',
    'about_source' => 'کد منبع',
    'about_source_of' => 'کد منبع همین نسخه',
    'about_releases' => 'انتشارها',
    'about_license_note' => ':product نرم‌افزار آزاد با مجوز GNU AGPL-3.0 است.',
    'about_credit' => 'بر پایه‌ی :upstream، © :year :author و مشارکت‌کنندگان.',

    // A verb and its auxiliary word stay on one line (\u{00A0} is a no-break space): a line
    // ending in «پشتیبانی» and the next opening with «می‌کنید،» cut the sentence in two.
    'auth_headline' => "همه‌ی دستگاه‌هایی که پشتیبانی\u{00A0}می‌کنید، در یک کنسول",
    'auth_subline' => "از مرورگر متصل\u{00A0}شوید، دستگاه‌ها و دفترچه‌های آدرس را سامان\u{00A0}دهید و از هر نشست گزارشی داشته\u{00A0}باشید؛ همه روی سرورهای خودتان.",
    'auth_point_connect' => 'اتصال به دستگاه از کلاینت وب یا برنامه‌ی بومی',
    'auth_point_organise' => 'دستگاه‌ها، گروه‌ها و دفترچه‌های آدرس در یکجا',
    'auth_point_audit' => 'اتصال‌ها، انتقال فایل‌ها و هشدارها در گزارش بازرسی',
    'copyright' => '© :year :vendor. همه‌ی حقوق محفوظ است.',

    // The one confirmation of the console (layouts/partials/confirm-modal.blade.php).
    'confirm_title' => 'لطفاً تأیید کنید',
    'confirm_yes' => 'تأیید',

];
