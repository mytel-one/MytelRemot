<?php

use App\Mail\TestMessage;
use App\Models\User;
use App\Services\Backups\BackupService;
use App\Support\Locale;
use App\Support\ProductName;

/*
|--------------------------------------------------------------------------
| The brand pass (order of 2026-12-21)
|--------------------------------------------------------------------------
| The site of the vendor is everywhere a customer reads, and the version the
| pages name is the product's own. The brand configuration is the one source
| of all of it: a customer who renames the product and names no site gets the
| same pages without a link to somebody else's.
*/

beforeEach(function () {
    $this->site = 'https://brand.example.test';
    $this->vendor = 'Example Vendor';

    config(['brand.website' => $this->site, 'brand.vendor' => $this->vendor]);
});

/** The link of the site as layouts/partials/site-link renders it with no extra class. */
function brandPassSiteLink(string $site): string
{
    return '<a href="'.$site.'" target="_blank" rel="noopener" class="mytel-site-link "';
}

/** The line of the brand as layouts/partials/copyright renders it with a site to lead to. */
function brandPassCopyright(string $site, string $vendor, ?string $locale = null): string
{
    $line = __('mytel_ui.copyright', ['year' => Locale::year(now()->year, $locale), 'vendor' => '@'], $locale);

    return str_replace('@', '<bdi><a href="'.$site.'" target="_blank" rel="noopener" title="brand.example.test">'.$vendor.'</a></bdi>', $line);
}

it('names, in the About box and in the foot of the sidebar, the version the installation names and not the console it derives from', function () {
    config(['brand.version' => '9.9.9', 'cortendesk.api_version' => '1.24.0', 'cortendesk.released_at' => null]);

    $html = $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->getContent();

    expect($html)
        ->toContain('<div class="rd-about-version">Version 9.9.9</div>')
        ->toContain('>v9.9.9</button>')
        // The release notes follow the product's version: a release of another project's number has no page here.
        ->toContain('/tag/v9.9.9')
        ->not->toContain('/tag/v1.24.0');

    preg_match('/<div class="rd-about-version">(.*?)<\/div>/s', $html, $version);

    expect($version[1] ?? '')->not->toContain('1.24.0');
});

it('shows no release date under a product version while the date the tree carries is the date of another number', function () {
    // Seen on a development sample that named only the version of the product: "Version 1.0.2"
    // over "Released December 6, 2026", the date of the console's own last release.
    config(['brand.version' => '9.9.9', 'cortendesk.api_version' => '1.24.0', 'cortendesk.released_at' => '2026-12-06']);

    $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()
        ->assertSee('<div class="rd-about-version">Version 9.9.9</div>', false)
        ->assertDontSee('rd-about-released', false);

    // Where the console reports the number of the product (the product image), the date named
    // with it is shown; and where no product version is named, the tree's date stays with the tree's number.
    config(['cortendesk.api_version' => '9.9.9', 'cortendesk.released_at' => '2026-12-13']);

    $this->get('/')->assertOk()
        ->assertSee('rd-about-released', false);

    config(['brand.version' => '', 'cortendesk.api_version' => '1.24.0', 'cortendesk.released_at' => '2026-12-06']);

    $this->get('/')->assertOk()
        ->assertSee('<div class="rd-about-version">Version 1.24.0</div>', false)
        ->assertSee('rd-about-released', false);
});

it('leads the About box to the site of the vendor, before the links the licence asks for, and ends it with the line of the brand', function () {
    $html = $this->actingAs(User::factory()->admin()->create())->get('/')->assertOk()->getContent();

    $site = brandPassSiteLink($this->site);
    $source = '<a href="'.config('brand.source_url').'" target="_blank" rel="noopener">'.__('mytel_ui.about_source').'</a>';
    $box = substr($html, (int) strpos($html, 'id="rd-about"'));

    expect($box)->toContain($site)
        ->toContain('<bdi>brand.example.test</bdi>')
        // One link to the site in the box, and it comes first.
        ->and(substr_count($box, $site))->toBe(1)
        ->and(strpos($box, $site))->toBeLessThan(strpos($box, $source));

    expect($box)->toContain(brandPassCopyright($this->site, $this->vendor));
});

it('carries the line of the brand and the site on every page an account opens, whatever it may reach', function () {
    $admin = User::factory()->admin()->create();

    foreach (['/', '/devices', '/users', '/address-books', '/logs/connections', '/account', '/settings', '/diagnostics', '/client-downloads'] as $path) {
        $page = $this->actingAs($admin)->get($path);

        if ($page->getStatusCode() !== 200) {
            throw new RuntimeException($path.' answered '.$page->getStatusCode());
        }

        expect($page->getContent())
            ->toContain('<footer class="mytel-page-foot">')
            ->toContain(brandPassSiteLink($this->site))
            ->toContain($this->vendor);
    }

    // The foot follows the brand, not what the account may reach: of the About box alone that account is kept.
    $staffHtml = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();

    expect($staffHtml)->toContain('<footer class="mytel-page-foot">')
        ->toContain(brandPassSiteLink($this->site))
        ->not->toContain('id="rd-about"');
});

it('leads from the foot of the side menu to the site, and renders no link to a site that is not named', function () {
    $html = $this->actingAs(User::factory()->create())->get('/')->assertOk()->getContent();

    expect($html)->toContain('<div class="mytel-sidebar-links">')
        ->toContain(brandPassSiteLink($this->site))
        ->toContain('<bdi>brand.example.test</bdi>');

    config(['brand.website' => '', 'brand.vendor' => '']);

    $plain = $this->get('/')->assertOk()->getContent();

    expect($plain)->not->toContain('mytel-site-link')
        ->not->toContain('mytel-page-foot')
        ->not->toContain('mytel-sidebar-links');
});

it('carries the line of the brand on every signed-out page, in the hero and under the card, and on the page of an error', function () {
    // A signed-out visitor asks for a page that is not there: the page of the error wears the signed-out layout.
    foreach (['/login', '/downloads', '/a-page-that-is-not-there'] as $path) {
        $page = $this->get($path);

        if ($page->getStatusCode() !== 200 && $page->getStatusCode() !== 404) {
            throw new RuntimeException($path.' answered '.$page->getStatusCode().' to '.$page->headers->get('Location'));
        }

        $html = $page->getContent();

        expect($html)->toContain('class="mytel-copyright mytel-auth-foot"')
            ->toContain('class="d-lg-none mytel-auth-stage-foot"')
            ->toContain('<a href="'.$this->site.'"')
            ->toContain(brandPassCopyright($this->site, $this->vendor));
    }

    config(['brand.vendor' => '']);

    $this->get('/login')->assertOk()
        ->assertDontSee('mytel-copyright', false);
});

it('names the product to a messenger the address of a page is shared in', function () {
    $product = config('brand.name');

    $signIn = $this->get('/login')->assertOk();

    // The title of the preview is the title of the tab.
    preg_match('/<title>(.*?)<\/title>/', $signIn->getContent(), $title);

    $signIn->assertSee('<meta property="og:type" content="website">', false)
        ->assertSee('<meta property="og:site_name" content="'.$product.'">', false)
        ->assertSee('<meta property="og:title" content="'.$title[1].'">', false)
        ->assertSee('<meta property="og:description" content="'.__('mytel_ui.meta_description', ['product' => $product]).'">', false)
        ->assertSee('<meta name="application-name" content="'.$product.'">', false);

    $console = $this->actingAs(User::factory()->create())->get('/')->assertOk();

    preg_match('/<title>(.*?)<\/title>/', $console->getContent(), $title);

    $console->assertSee('<meta property="og:site_name" content="'.$product.'">', false)
        ->assertSee('<meta property="og:title" content="'.$title[1].'">', false);
});

it('gives an e-mail the band of the brand and the signature of the vendor', function () {
    $html = (new TestMessage)->render();
    $line = __('mytel_ui.copyright', ['year' => Locale::year(now()->year), 'vendor' => $this->vendor]);

    expect($html)->toContain('background:#020914')
        ->toContain('border-bottom:3px solid #ff9f22')
        ->toContain(asset('assets/images/brand/icon-192.png'))
        ->toContain('<bdi>'.ProductName::for().'</bdi>')
        ->toContain($line)
        ->toContain(__('mail.signature_website').': <bdi><a href="'.$this->site.'"')
        ->toContain('>brand.example.test</a></bdi>')
        ->not->toContain('letter-spacing');

    config(['brand.website' => '', 'brand.vendor' => '']);

    $plain = (new TestMessage)->render();

    expect($plain)->not->toContain($this->site)
        ->not->toContain($this->vendor)
        ->not->toContain(__('mail.signature_website'))
        ->toContain(__('mail.sent_by_app_at_url', ['app' => config('app.name'), 'url' => rtrim(config('app.url'), '/')]));
});

it('gives a Persian e-mail the Persian name, the Persian digits and the right-to-left direction', function () {
    app()->setLocale('fa');

    $html = (new TestMessage)->render();
    $digits = Locale::year(now()->year, 'fa');

    expect($html)->toContain('<html lang="fa" dir="rtl">')
        ->toContain('line-height:1.9')
        ->toContain(ProductName::for('fa'))
        ->toContain(__('mail.signature_website', [], 'fa').': <bdi><a href="'.$this->site.'"')
        ->toContain(__('mytel_ui.copyright', ['year' => $digits, 'vendor' => $this->vendor], 'fa'))
        // The year of the line is read in Persian digits, as on a Persian page.
        ->and($digits)->toMatch('/^[۰-۹]+$/u');
});

it('names an archive of the console after the product, and keeps the archives of the earlier name in the same list by their time', function () {
    $dir = sys_get_temp_dir().'/brand-pass-backup-'.bin2hex(random_bytes(4));
    mkdir($dir, 0700, true);
    config(['cortendesk.backups_path' => $dir]);

    try {
        // Written before the product was named.
        touch($dir.'/cortendesk-backup-20260102-000000.tar');
        // Written since.
        touch($dir.'/mytel-remote-backup-20260103-000000.tar');
        // An older one of the new name and a newer one of the old name: the order is by time, not by name.
        touch($dir.'/cortendesk-backup-20260105-000000.tar');
        touch($dir.'/mytel-remote-backup-20260104-000000.tar');
        // Not an archive of this console.
        touch($dir.'/mytel-remote-backup-notes.txt');

        $service = app(BackupService::class);

        expect(array_column($service->list(), 'name'))->toBe([
            'cortendesk-backup-20260105-000000.tar',
            'mytel-remote-backup-20260104-000000.tar',
            'mytel-remote-backup-20260103-000000.tar',
            'cortendesk-backup-20260102-000000.tar',
        ])
            ->and($service->path('cortendesk-backup-20260102-000000.tar'))->toBe($dir.'/cortendesk-backup-20260102-000000.tar')
            ->and($service->path('mytel-remote-backup-notes.txt'))->toBeNull()
            ->and(BackupService::PREFIX)->toBe('mytel-remote-backup-');
    } finally {
        foreach (glob($dir.'/*') ?: [] as $file) {
            @unlink($file);
        }
        @rmdir($dir);
    }
});

it('hands the browser client page the version of the product and the site of the vendor', function () {
    config(['brand.version' => '9.9.9', 'cortendesk.api_version' => '1.24.0']);

    $html = $this->actingAs(User::factory()->create())->get('/webclient')->assertOk()->getContent();

    // The block the client reads, on one line: a failure shows it whole.
    $block = str_replace("\n", ' | ', substr($html, (int) strpos($html, 'productName')));

    // The console writes the address as JSON, where a slash is escaped.
    expect($block)->toContain('version: "9.9.9",')
        ->toContain('website: "https:\/\/brand.example.test",');

    config(['brand.website' => '']);

    $this->get('/webclient')->assertOk()
        ->assertSee('website: "",', false);
});
