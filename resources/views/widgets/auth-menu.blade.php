@if ($renderData->isLazyResponse)
    @if ($renderData->isAuthenticated && $renderData->accountUrl !== null)
        <details class="relative">
            <summary
                aria-label="{{ __('capell-theme-foundation::generic.account_menu') }}"
                class="capell-product-nav-item nav-item cursor-pointer list-none"
            >
                <span
                    aria-hidden="true"
                    class="inline-flex size-8 items-center justify-center rounded-full bg-primary text-sm font-semibold text-white"
                    >{{ $renderData->avatarInitials }}</span
                >
                <span class="sr-only">{{ $renderData->displayName }}</span>
            </summary>
            <div
                class="absolute end-0 z-20 mt-2 min-w-40 rounded-md bg-[var(--foundation-card-bg)] p-2 shadow-lg"
            >
                <a
                    href="{{ $renderData->accountUrl }}"
                    class="block rounded px-3 py-2 hover:bg-[var(--foundation-muted-bg)]"
                    >{{ __('capell-theme-foundation::generic.account') }}</a
                >
            </div>
        </details>
    @elseif (! $renderData->isAuthenticated && $renderData->loginUrl !== null)
        <a
            href="{{ $renderData->loginUrl }}"
            class="capell-product-nav-item nav-item"
            >{{ __('capell-theme-foundation::generic.log_in') }}</a
        >
    @endif
@elseif ($renderData->loginUrl !== null || $renderData->accountUrl !== null)
    <div
        @if (($authMenuFragmentUrl ?? null) !== null)
            data-deferred-fragment
            data-deferred-fragment-url="{{ $authMenuFragmentUrl }}"
            data-deferred-fragment-refresh="pageshow"
            data-auth-menu-placeholder
            @if ($renderData->loginUrl !== null)
                data-auth-menu-login-url="{{ $renderData->loginUrl }}"
                data-auth-menu-login-label="{{ __('capell-theme-foundation::generic.log_in') }}"
            @endif
        @endif
    >
        @if ($renderData->loginUrl !== null)
            <a
                href="{{ $renderData->loginUrl }}"
                class="capell-product-nav-item nav-item"
                >{{ __('capell-theme-foundation::generic.log_in') }}</a
            >
        @endif
    </div>
@endif
