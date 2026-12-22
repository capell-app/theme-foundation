<?php

declare(strict_types=1);

namespace Capell\FoundationTheme\Actions;

use Capell\FoundationTheme\Data\AuthMenuInputData;
use Capell\FoundationTheme\Data\AuthMenuRenderData;
use Capell\LayoutBuilder\Contracts\WidgetExtensions\WidgetExtensionBatchPayloadResolver;
use Capell\LayoutBuilder\Data\WidgetExtensions\WidgetExtensionPayloadBatchData;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

final readonly class ResolveAuthMenuPayloadsAction implements WidgetExtensionBatchPayloadResolver
{
    public function __construct(private Request $request) {}

    /** @return array<string, AuthMenuRenderData> */
    public function resolve(WidgetExtensionPayloadBatchData $batch): array
    {
        $isLazyResponse = $this->isLazyResponse();
        $user = $isLazyResponse ? $this->request->user() : null;
        $authenticatedUser = $user instanceof Authenticatable ? $user : null;
        $displayName = $authenticatedUser instanceof Authenticatable ? $this->displayName($authenticatedUser) : null;
        $avatarInitials = $displayName === null ? null : $this->avatarInitials($displayName);
        $payloads = [];

        foreach ($batch->items as $item) {
            if (! $item->input instanceof AuthMenuInputData) {
                continue;
            }

            $payloads[$item->instanceId] = new AuthMenuRenderData(
                instanceId: $item->instanceId,
                loginUrl: $this->namedUrl('login'),
                isLazyResponse: $isLazyResponse,
                isAuthenticated: $authenticatedUser instanceof Authenticatable,
                displayName: $displayName,
                avatarInitials: $avatarInitials,
                accountUrl: $this->namedUrl('dashboard'),
            );
        }

        return $payloads;
    }

    private function isLazyResponse(): bool
    {
        return $this->request->routeIs('capell-layout-builder.layout-widgets.*');
    }

    /** A site without the page gets no link, because a guessed address would be a 404. */
    private function namedUrl(string $routeName): ?string
    {
        return Route::has($routeName) ? route($routeName) : null;
    }

    private function displayName(Authenticatable $user): string
    {
        $name = data_get($user, 'name');
        if (is_string($name) && trim($name) !== '') {
            return trim($name);
        }

        $email = data_get($user, 'email');

        return is_string($email) && trim($email) !== ''
            ? trim($email)
            : __('capell-theme-foundation::generic.account');
    }

    private function avatarInitials(string $displayName): string
    {
        $parts = preg_split('/\s+/', trim($displayName)) ?: [];
        $initials = collect($parts)
            ->filter(static fn (mixed $part): bool => is_string($part) && $part !== '')
            ->take(2)
            ->map(static fn (string $part): string => Str::upper(Str::substr($part, 0, 1)))
            ->implode('');

        return $initials !== '' ? $initials : 'A';
    }
}
