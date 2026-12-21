<?php

use App\Livewire\AccountProfile;
use App\Livewire\SettingsPage;
use App\Livewire\TwoFactorSettings;
use App\Models\User;
use Livewire\Livewire;

/*
 * The account, two-factor and settings pages after the design audit of
 * 2026-12-12 (groups D and M4): the direction of a technical value, the shape
 * of a code chip, the width of a field on a phone and a few wordings are
 * settled in the markup of the pages and in the two complete catalogs. The
 * theme, the top bar, the tab strip and the switches belong to the stylesheets
 * and are not checked here.
 */

function accountSettingsAdmin(string $locale = 'en'): User
{
    return User::factory()->admin()->create(['locale' => $locale]);
}

/** The settings component alone, so that the markup of the shell is not in the way. */
function accountSettingsComponent(string $locale = 'en'): string
{
    app()->setLocale($locale);

    return Livewire::actingAs(accountSettingsAdmin($locale))->test(SettingsPage::class)->html();
}

/** The five environment variables of a relay run elsewhere, in the order the page lists them. */
function accountSettingsRelayVariables(): array
{
    return ['SINGLE_BANDWIDTH', 'TOTAL_BANDWIDTH', 'LIMIT_SPEED', 'DOWNGRADE_THRESHOLD', 'DOWNGRADE_START_CHECK'];
}

// --- Settings: what a right-to-left reader meets ---------------------------

it('keeps the path of the downloads page whole inside a Persian sentence', function () {
    // D-1. As loose text in a right-to-left sentence the leading slash is a
    // neutral character: it drifted to the far end and the link read "downloads/".
    expect(accountSettingsComponent('fa'))->toContain('<bdi>/downloads</bdi>');
});

it('reads a field that takes an address, a URL, a key or a scheme from the left', function () {
    // M4-6. These are plain text inputs: on the Persian page they inherited the
    // direction of the page, while the number and e-mail fields beside them
    // were already made left-to-right by the theme.
    app()->setLocale('fa');
    $page = Livewire::actingAs(accountSettingsAdmin('fa'))->test(SettingsPage::class);

    foreach (['idServer', 'relayServer', 'publicKey', 'rdgenUrl', 'clientUrlScheme'] as $property) {
        expect($page->html())->toContain('dir="ltr" wire:model="'.$property.'"');
    }

    // The ICE field is on the page only while the web client uses WebRTC, and
    // a relay row only once one has been added.
    $page->set('webClientWebRtc', true)->call('addRelay');

    expect($page->html())->toContain('dir="ltr" wire:model="webClientIceServers"')
        ->and($page->html())->toContain('dir="ltr" wire:model="relayServers.0.address"');
});

it('fits the example of the ICE servers into its field, read from its start', function () {
    // D-8, M4-7. The old example ran to 70 characters: on a Persian page the
    // field cut its beginning off, on an English one its end.
    $html = Livewire::actingAs(accountSettingsAdmin())->test(SettingsPage::class)
        ->set('webClientWebRtc', true)
        ->html();

    expect($html)->toContain('dir="ltr" wire:model="webClientIceServers" placeholder="stun:host:3478, turn:…"');
});

it('keeps every short code chip whole and left-to-right', function () {
    // D-6. "level1-tech-support" broke at its hyphen: its first half ended a
    // line at the far left and its second began the next line at the far right.
    $html = accountSettingsComponent();

    expect($html)->toContain('<code class="text-nowrap" dir="ltr">level1-tech-support</code>')
        ->and($html)->toContain('<code class="text-nowrap" dir="ltr">relay-servers</code>')
        ->and($html)->toContain('<code class="text-nowrap" dir="ltr">ENCRYPTED_ONLY</code>')
        ->not->toContain('<code>level1-tech-support</code>')
        ->not->toContain('<code>relay-servers</code>');
});

it('shows the variables of a relay run elsewhere as one left-to-right list', function () {
    // D-6, D-22, M4-13. In a sentence the five names and four commas made one
    // long left-to-right island inside a Persian paragraph, met from the wrong
    // end, and every comma floated loose between two chips.
    foreach (['en', 'fa'] as $locale) {
        $html = accountSettingsComponent($locale);

        expect($html)->toContain('<ul class="list-unstyled d-inline-flex flex-column gap-1 fs-13 text-nowrap mb-0" dir="ltr">');

        foreach (accountSettingsRelayVariables() as $variable) {
            expect($html)->toContain('<li><code>'.$variable.'</code></li>');
        }

        expect($html)->not->toContain('<code>SINGLE_BANDWIDTH</code>,');
    }
});

it('ends a sentence on a colon before its code chip, not on a full stop after it', function () {
    // M4-13. A chip carries its own padding, so a full stop written after it
    // stood apart from the word.
    foreach (['en' => 'such as:', 'fa' => 'برای نمونه:'] as $locale => $ending) {
        app()->setLocale($locale);

        expect(__('settings.used_by_links_that_open'))->toEndWith($ending);
    }

    $html = accountSettingsComponent();

    expect($html)->toContain(__('settings.used_by_links_that_open').' <code class="text-nowrap" dir="ltr">level1-tech-support</code></div>')
        ->and($html)->toContain(__('settings.base_url_only_cortendesk_appends').' <code class="text-nowrap" dir="ltr">/notify</code></div>')
        ->not->toContain('level1-tech-support</code>.')
        ->not->toContain('/notify</code>.');
});

// --- Settings: widths and actions ------------------------------------------

it('gives a short field the full width of the card on a phone', function () {
    // M4-11. On a 300-pixel card the scheme field kept 280 pixels and the
    // number fields 140, so they stood apart from every full-width field.
    $html = accountSettingsComponent();

    // Every tab is in the page, the hidden ones too: five number fields and the scheme.
    expect(substr_count($html, '<div class="col-12 col-sm-3">'))->toBe(5)
        ->and($html)->toContain('<div class="col-12 col-sm-5">')
        ->and($html)->not->toContain('max-width: 140px')
        ->not->toContain('max-width: 280px');

    // The message of a field that failed is still shown right under the field:
    // the theme displays it as the next sibling of the invalid control.
    $page = Livewire::actingAs(accountSettingsAdmin())->test(SettingsPage::class)
        ->set('onlineWindow', 86400)
        ->call('save')
        ->assertHasErrors('onlineWindow');

    // (Livewire writes bookkeeping comments around a block of its own.)
    expect(preg_match('/<input[^>]*wire:model="onlineWindow"[^>]*>\s*(?:<!--.*?-->\s*)*<div class="invalid-feedback">/', $page->html()))->toBe(1);
});

it('offers the Save action of the Server tab at its top as well as under its last field', function () {
    // M4-22. The only Save button of the tab sat about four screens down on a
    // phone, and nothing on the way said that the changes wait for it.
    $html = accountSettingsComponent();
    // The theme's disabled attribute leaves a space before ">" when it is not set.
    $button = preg_quote('<button type="submit" class="btn btn-primary"', '/').'[^>]*>'
        .preg_quote('<i class="ri-save-line me-1"></i>'.__('settings.save_settings').'</button>', '/');

    // The first thing in the form, before the first field.
    expect(preg_match('/<form wire:submit="save">\s*<div class="d-sm-none mb-3">\s*'.$button.'\s*<\/div>\s*<div class="mb-3">\s*<label class="form-label">/', $html))->toBe(1);
});

it('gives the Client Setup tab an icon of its own, not the download tray', function () {
    // D-24. It carried the download-tray icon, the picture of Client Downloads
    // in the sidebar, and nothing in the tab is about downloading.
    $html = accountSettingsComponent();

    expect(substr_count($html, 'ri-settings-3-line'))->toBe(1)
        ->and($html)->not->toContain('ri-download-2-line');
});

it('names the switch that turns single sign-on off after the product, in both languages', function () {
    // DEF-093. The SSO tab told the customer to write the console's own variable
    // into .env: the name of another product on a page of this one. The entry
    // point of the image maps the name of the product onto it.
    foreach (['en', 'fa'] as $locale) {
        $html = accountSettingsComponent($locale);

        expect($html)->toContain('<code class="text-nowrap" dir="ltr">MYTEL_REMOTE_SSO_DISABLED=true</code>')
            ->and($html)->not->toContain('CORTENDESK_');
    }
});

// --- Settings: Persian wordings --------------------------------------------

it('closes the example of a left-to-right field in a right-to-left isolate', function () {
    // The host, relay, key, URL and address-list fields read from the left
    // (M4-6), so a Persian example or note laid out plain put its first word
    // after the address.
    app()->setLocale('fa');
    $placeholders = [
        'settings.e_g_hbbs_example_com', 'settings.e_g_hbbs_example_com_2', 'settings.contents_of_id_ed25519_pub',
        'settings.one_apprise_url_per_line', 'settings.stored_leave_blank_to_keep',
    ];

    foreach ($placeholders as $key) {
        expect(__($key))->toStartWith("\u{2067}")->toEndWith("\u{2069}");
    }

    $page = Livewire::actingAs(accountSettingsAdmin('fa'))->test(SettingsPage::class);

    // The list of addresses is on the page only while the destinations are
    // typed in here rather than kept by Apprise under a configuration key.
    expect($page->html())->toContain('placeholder="'.__('settings.e_g_hbbs_example_com').'"')
        ->and($page->set('appriseMode', 'urls')->html())->toContain('placeholder="'.__('settings.one_apprise_url_per_line').'"');
});

it('names the page it links to inside quotes in the Persian help text', function () {
    // D-7. The link and the first word after it were written with no space
    // between them and read as one word.
    app()->setLocale('fa');

    $leadIn = __('settings.adds_link_beneath_sign_in');
    $page = __('common.client_downloads');
    $after = __('settings.text');

    expect($leadIn)->toEndWith('«')
        ->and($after)->toStartWith('» منتشر')
        ->and(accountSettingsComponent('fa'))->toContain($leadIn.' <a href="'.route('client-downloads').'">'.$page.'</a>'.$after);
});

it('names the fields and the tab of the Persian page in words of the interface', function () {
    // M4-18. "Scheme" was transliterated, the name of the tab was dropped into
    // the sentence without quotes, and "host:port" had no space after its colon.
    app()->setLocale('fa');

    expect(__('settings.client_url_scheme'))->toBe('الگوی نشانی کلاینت')
        ->and(__('validation.attributes.clientUrlScheme'))->toBe('الگوی نشانی کلاینت')
        ->and(__('settings.host_port_of_rendezvous_server'))->toStartWith('میزبان و پورت سرور ملاقات')
        ->and(__('settings.and_hidden_from_console_and'))->toContain('در برگه‌ی «در انتظار» صفحه‌ی دستگاه‌ها');
});

// --- Account ---------------------------------------------------------------

it('keeps every segment of the appearance selector on one line', function () {
    // M4-4. On a phone the third label, "Match system", broke over two lines
    // and stood taller than its two neighbours. Below sm it is "System", and
    // the three labels keep half their padding; from sm up nothing has changed.
    $html = Livewire::actingAs(accountSettingsAdmin())->test(AccountProfile::class)->html();

    expect($html)->toContain('<span class="d-sm-none">'.__('common.system').'</span><span class="d-none d-sm-inline">'.__('account.match_system').'</span>')
        ->and(substr_count($html, 'class="btn btn-outline-primary px-2 px-sm-3 text-nowrap"'))->toBe(3);
});

it('shows the sign-in name so that it can be read and copied', function () {
    // M4-8. In a disabled field the name was drawn at 2.35:1 in the light
    // theme, and a disabled field cannot be selected.
    $html = Livewire::actingAs(accountSettingsAdmin())->test(AccountProfile::class)->html();

    expect(preg_match('/<input type="text" id="account-username" class="form-control" dir="ltr" value="[^"]*" readonly>/', $html))->toBe(1)
        ->and($html)->toContain('<label class="form-label" for="account-username">')
        ->and($html)->not->toContain(' disabled>');
});

it('lets a display name take its direction from its own first letter', function () {
    // M4-6. A name is prose, not a technical value: a Persian name starts on
    // the right, a Latin one on the left.
    expect(Livewire::actingAs(accountSettingsAdmin())->test(AccountProfile::class)->html())
        ->toContain('dir="auto" wire:model="name"');
});

it('offers the language menu at the width of the card on a phone', function () {
    // M4-11. The select kept the width of its longest option, 182 pixels, under
    // two fields 300 pixels wide.
    $html = Livewire::actingAs(accountSettingsAdmin())->test(AccountProfile::class)->html();

    expect(preg_match('/<div class="row">\s*<div class="col-12 col-sm-auto">\s*<select id="account-locale" class="form-select[^"]*"/', $html))->toBe(1)
        ->and($html)->not->toContain('w-auto');
});

it('starts the line under the display name with a capital', function () {
    // D-18. "no email on file" was the one English line of the page that did not.
    expect(__('account.no_email_on_file'))->toBe('No email on file');
});

// --- Two-factor ------------------------------------------------------------

it('heads the two-factor card with its status on its own page', function () {
    // D-19, M4-16. The card repeated the title of the page right under it.
    $this->actingAs(accountSettingsAdmin())->get(route('account.two-factor'))->assertOk()
        ->assertSee('<h2 class="header-title">'.__('common.status').'</h2>', false)
        ->assertDontSee('<h2 class="header-title">'.__('common.two_factor_authentication').'</h2>', false);

    // On the account page the card sits among others and keeps its own name.
    $this->get(route('account'))->assertOk()
        ->assertSee('<h2 class="header-title">'.__('common.two_factor_authentication').'</h2>', false)
        ->assertDontSee('<h2 class="header-title">'.__('common.status').'</h2>', false);
});

it('reads the secret and the code of the two-factor setup from the left', function () {
    // M4-6 and M4-11, on a state of the page that no capture shows. The secret is no
    // longer a one-line field (G2-6): it is a block that wraps, shown from the left
    // inside it, with the copy button at its end. The block itself is marked as
    // left-to-right: as a paragraph of a Persian page it sat flush to the right and
    // its groups were typed in reverse.
    $html = Livewire::actingAs(accountSettingsAdmin())->test(TwoFactorSettings::class)->call('startSetup')->html();

    expect($html)->toContain('<span class="rd-mono rd-secret-text" id="tf-secret" dir="ltr">')
        ->and($html)->not->toContain('class="form-control rd-mono" dir="ltr" readonly')
        ->and($html)->toContain('dir="ltr" wire:model="confirmCode" placeholder="123456">')
        ->and($html)->toContain('<div class="col-12 col-sm-4">')
        ->not->toContain('max-width:180px');
});
