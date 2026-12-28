@props([
    'site',
    'contactPage' => null,
    {{-- The logos the footer chose for its own colours. --}}
    'logos' => null,
])

@php
    use Capell\FoundationTheme\Support\BreakableAddress;
    use Capell\FoundationTheme\Support\SiteLogos;
    use Capell\Frontend\Facades\Frontend;

    $logos ??= SiteLogos::on($site);
    $businessName = $site->getMeta('business_name');
    $email = $site->getMeta('email');
    $phone = $site->getMeta('phone');
    $siteRelations = method_exists($site, 'getRelations') ? $site->getRelations() : [];
    $siteTranslation = $siteRelations['translation'] ?? null;
    $siteTitle = data_get($siteTranslation, 'title', $site->name);
    $tagline = data_get($siteTranslation, 'meta.tagline');
    $contactUrl = $contactPage?->pageUrl?->full_url;
@endphp

<div {{ $attributes->merge(['class' => 'footer-site-info space-y-4']) }}>
    <a
        href="{{ $site->siteDomain->url }}"
        class="hover:text-primary focus:text-primary mb-3 inline-block"
    >
        @if ($logos !== [])
            @foreach ($logos as $logo)
                <x-capell::logo
                    :media="$logo['media']"
                    :class="trim('footer-logo max-h-14 max-w-56 object-contain object-top ' . $logo['class'])"
                />
            @endforeach
        @else
            <span class="footer-logo-text text-2xl leading-tight font-semibold">
                {{ $siteTitle }}
            </span>
        @endif
    </a>

    @if ($tagline)
        <p class="footer-tagline max-w-prose text-sm leading-6 text-[var(--color-footer-muted)]">{{ $tagline }}</p>
    @endif

    @if ($businessName || $email || $phone || $contactUrl)
        <address
            class="footer-contact text-sm leading-6 text-[var(--color-footer-muted)] not-italic"
        >
            @if ($businessName)
                <div>{{ $businessName }}</div>
            @endif

            @if ($email)
                <div>
                    <a
                        href="mailto:{{ $email }}"
                        class="hover:text-primary focus:text-primary"
                    >
                        <span>{{ BreakableAddress::html($email) }}</span>
                    </a>
                </div>
            @endif

            @if ($phone)
                <div>
                    <a
                        href="tel:{{ preg_replace('/[^0-9+]/', '', $phone) }}"
                        class="hover:text-primary focus:text-primary"
                    >
                        {{ $phone }}
                    </a>
                </div>
            @endif

            @if ($contactUrl)
                <div>
                    <a
                        href="{{ $contactUrl }}"
                        class="hover:text-primary focus:text-primary font-medium text-[var(--color-footer-link)]"
                        wire:navigate
                    >
                        {{ $contactPage->getTranslation('label') ?? __('capell-theme-foundation::generic.contact') }}
                    </a>
                </div>
            @endif
        </address>
    @endif

    @php
        // An extension that keeps the social links, such as Socials, hands over the ones to show
        // while it is on. An empty list means the owner shows none.
        $socialLinks = Frontend::getFrontendData('site.social_links') ?? $site->getMeta('social_links');
    @endphp

    @if ($socialLinks)
        <x-capell::footer.social-links :links="$socialLinks" />
    @endif
</div>
