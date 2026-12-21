{{-- Plain HTML with inline styles: mail clients strip <link> and most <style>
     blocks, and there is no build step to inline anything for us. --}}
<!DOCTYPE html>
{{-- `lang` stays the first attribute; the direction follows the language, so
     a Persian e-mail reads right-to-left in every mail client. --}}
@php
    $mytelDir = \App\Support\Locale::direction(app()->getLocale());
    $mytelVendor = trim((string) config('brand.vendor'));
    $mytelSite = trim((string) config('brand.website'));
    // A Persian line wants more air than a Latin one (docs/LOCALIZATION.md).
    $mytelLine = $mytelDir === 'rtl' ? '1.9' : '1.6';
@endphp
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ $mytelDir }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $title ?? config('app.name') }}</title>
</head>
<body style="margin:0;padding:0;background:#f4f5f7;font-family:'Vazirmatn',-apple-system,BlinkMacSystemFont,'Segoe UI',Roboto,Helvetica,Arial,sans-serif;color:#26303e;">
<table role="presentation" width="100%" cellpadding="0" cellspacing="0" style="background:#f4f5f7;padding:24px 12px;">
    <tr>
        <td align="center">
            {{-- The card of the brand: the navy of the console above, the orange of the
                 product as its rule, the corners of 20 px of a card of the console. The
                 mark is a picture served by the console itself; where a mail client holds
                 pictures back, the band keeps the name. No tracking between the letters
                 of the name: it tears the joined letters of Persian. --}}
            <table role="presentation" width="100%" cellpadding="0" cellspacing="0"
                   style="max-width:560px;background:#ffffff;border-radius:20px;overflow:hidden;border:1px solid #e3e6ea;">
                <tr>
                    <td style="background:#020914;border-bottom:3px solid #ff9f22;padding:18px 24px;">
                        <table role="presentation" cellpadding="0" cellspacing="0" border="0">
                            <tr>
                                <td valign="middle" style="padding:0;">
                                    <img src="{{ asset('assets/images/brand/icon-192.png') }}" alt="" width="36" height="36"
                                         style="display:block;width:36px;height:36px;border:0;">
                                </td>
                                <td valign="middle" style="padding:0;font-size:12px;line-height:12px;">&nbsp;&nbsp;</td>
                                <td valign="middle" style="padding:0;color:#edf5ff;font-size:18px;font-weight:600;line-height:36px;">
                                    <bdi>{{ \App\Support\ProductName::for() }}</bdi>
                                </td>
                            </tr>
                        </table>
                    </td>
                </tr>
                <tr>
                    <td style="padding:24px;font-size:15px;line-height:{{ $mytelLine }};">
                        {{ $slot }}
                    </td>
                </tr>
                <tr>
                    <td style="padding:14px 24px 18px;background:#fafbfc;border-top:1px solid #e3e6ea;font-size:12px;line-height:{{ $mytelLine }};color:#5f6c7b;">
                        @php($footer = trim((string) \App\Models\Setting::get('smtp_footer', '')))
                        @if ($footer !== '')
                            {!! nl2br(e($footer)) !!}
                        @else
                            {{ __('mail.sent_by_app_at_url', ['app' => config('app.name'), 'url' => rtrim((string) config('app.url'), '/')]) }}
                        @endif
                        {{-- The signature of the brand under every mail: the vendor, the year,
                             and the address of its site where the brand configuration names
                             one. The address is an island of its own. --}}
                        @if ($mytelVendor !== '')
                            <br>
                            {{ __('mytel_ui.copyright', ['year' => \App\Support\Locale::year(now()->year), 'vendor' => $mytelVendor]) }}
                            @if ($mytelSite !== '')
                                <br>
                                {{ __('mail.signature_website') }}: <bdi><a href="{{ $mytelSite }}" dir="ltr" style="color:#5f6c7b;text-decoration:underline;">{{ \parse_url($mytelSite, PHP_URL_HOST) ?: $mytelSite }}</a></bdi>
                            @endif
                        @endif
                    </td>
                </tr>
            </table>
        </td>
    </tr>
</table>
</body>
</html>
