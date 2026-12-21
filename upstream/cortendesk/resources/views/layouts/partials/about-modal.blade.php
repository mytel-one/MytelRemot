{{-- About dialog, opened from the version in the sidebar footer. Only the
     people who see that version line get it.

     The version is the product's own (App\Support\ProductVersion), and the
     first link is the site of the vendor. The links that follow are the ones
     the AGPL asks for. --}}
@if (auth()->user()?->consoleAllows('setting'))
    @php
        $aboutVersion = \App\Support\ProductVersion::current();
        $aboutReleased = \App\Support\ProductVersion::releasedAt();
        $aboutUpgrade = \App\Support\UpdateChecker::upgradeAvailable();
        $aboutChecked = \App\Support\UpdateChecker::latestVersion() !== null;
        $aboutReleases = (string) config('brand.releases_url');
        $aboutNotes = static fn (string $version): ?string => $aboutReleases === ''
            ? null
            : rtrim($aboutReleases, '/') . '/tag/v' . $version;
        // The source of the version that runs here. The AGPL (section 13)
        // asks for it by name; the installer writes MYTEL_REMOTE_VERSION.
        $aboutVersionInstalled = (string) config('brand.version');
        $aboutSourceOfVersion = $aboutVersionInstalled === '' ? null : $aboutNotes($aboutVersionInstalled);
        // The credit the AGPL requires. The names and addresses come from the
        // brand configuration; the wording is translated.
        $aboutCredit = [
            'upstream' => '<a href="'.config('brand.upstream_url').'" target="_blank" rel="noopener">'.config('brand.upstream_name').'</a>',
            'author' => '<a href="'.config('brand.upstream_author_url').'" target="_blank" rel="noopener">'.config('brand.upstream_author').'</a>',
            'year' => \App\Support\Locale::year(now()->year),
        ];
    @endphp
    <div class="modal fade" id="rd-about" tabindex="-1" aria-labelledby="rd-about-title" aria-hidden="true">
        <div class="modal-dialog modal-dialog-centered rd-about-dialog">
            <div class="modal-content rd-about">
                <button type="button" class="btn-close rd-about-close" data-bs-dismiss="modal" aria-label="{{ __('common.close') }}"></button>

                <img src="{{ asset('assets/images/brand/mytel-remote-icon.svg') }}" alt="" width="64" height="64" class="rd-about-logo">
                <h5 class="rd-about-title" id="rd-about-title">{{ \App\Support\ProductName::for() }}</h5>
                <p class="rd-about-tagline">{{ __('mytel_ui.about_tagline') }}</p>
                {{-- A version is a technical identifier: it keeps its Latin digits in every
                     language and stands as one left-to-right island (docs/LOCALIZATION.md). --}}
                <div class="rd-about-version">{!! __('nav.about_version', ['version' => \App\Support\Locale::identifier($aboutVersion)]) !!}</div>
                @if ($aboutReleased)
                    <div class="rd-about-released">{{ __('nav.about_released', ['date' => \App\Support\Locale::dateWords(\Illuminate\Support\Carbon::parse($aboutReleased))]) }}</div>
                @endif

                @if ($aboutUpgrade)
                    <div class="rd-about-status rd-about-status-new">
                        <i class="ri-download-cloud-2-line"></i>
                        <span>{{ __('nav.about_new_version', ['version' => $aboutUpgrade]) }}</span>
                    </div>
                    @if ($aboutNotes($aboutUpgrade))
                        <a href="{{ $aboutNotes($aboutUpgrade) }}" target="_blank" rel="noopener" class="btn btn-primary btn-sm rd-about-notes">
                            {{ __('nav.about_release_notes_for', ['version' => $aboutUpgrade]) }} <i class="ri-arrow-right-up-line"></i>
                        </a>
                    @endif
                @else
                    @if (\App\Support\UpdateChecker::enabled())
                        <div class="rd-about-status {{ $aboutChecked ? 'rd-about-status-ok' : 'rd-about-status-unknown' }}">
                            @if ($aboutChecked)
                                <i class="ri-check-line"></i><span>{{ __('nav.up_to_date') }}</span>
                            @else
                                <i class="rd-dot rd-dot-lg"></i><span>{{ __('nav.release_check_unavailable') }}</span>
                            @endif
                        </div>
                    @endif
                    @if ($aboutNotes($aboutVersion))
                        <a href="{{ $aboutNotes($aboutVersion) }}" target="_blank" rel="noopener" class="btn btn-secondary btn-sm rd-about-notes">
                            {{ __('nav.about_release_notes_for', ['version' => $aboutVersion]) }} <i class="ri-arrow-right-up-line"></i>
                        </a>
                    @endif
                @endif

                {{-- Open-source notice. The AGPL requires it, so it stays while
                     every donation link is gone. The first link is the offer of the
                     Corresponding Source of this version to the users of the network
                     service (section 13): the release of that version, where its source
                     and its build information are published. --}}
                <div class="rd-about-foot">
                    <p class="rd-about-license">{{ __('mytel_ui.about_license_note', ['product' => \App\Support\ProductName::for()]) }}</p>
                    <nav class="rd-about-links" aria-label="{{ __('nav.about_license') }}">
                        {{-- The site of the vendor comes first; the links the AGPL asks for follow. --}}
                        @include('layouts.partials.site-link')
                        @if ($aboutSourceOfVersion)
                            <a href="{{ $aboutSourceOfVersion }}" target="_blank" rel="noopener">{{ __('mytel_ui.about_source_of') }}</a>
                        @endif
                        @if (config('brand.source_url'))
                            <a href="{{ config('brand.source_url') }}" target="_blank" rel="noopener">{{ __('mytel_ui.about_source') }}</a>
                        @endif
                        @if ($aboutReleases)
                            <a href="{{ $aboutReleases }}" target="_blank" rel="noopener">{{ __('mytel_ui.about_releases') }}</a>
                        @endif
                        <a href="https://www.gnu.org/licenses/agpl-3.0.html" target="_blank" rel="noopener">{{ __('nav.about_license') }}</a>
                    </nav>
                    <p class="rd-about-credit">{!! __('mytel_ui.about_credit', $aboutCredit) !!}</p>
                    @include('layouts.partials.copyright', ['class' => 'rd-about-credit'])
                </div>
            </div>
        </div>
    </div>
@endif
