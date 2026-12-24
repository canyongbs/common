<?php

/*
<COPYRIGHT>

    Copyright © 2016-2026, Canyon GBS LLC. All rights reserved.

    Canyon GBS Common is licensed under the Elastic License 2.0. For more details,
    see https://github.com/canyongbs/common/blob/main/LICENSE.

    Notice:

    - You may not provide the software to third parties as a hosted or managed
      service, where the service provides users with access to any substantial set of
      the features or functionality of the software.
    - You may not move, change, disable, or circumvent the license key functionality
      in the software, and you may not remove or obscure any functionality in the
      software that is protected by the license key.
    - You may not alter, remove, or obscure any licensing, copyright, or other notices
      of the licensor in the software. Any use of the licensor’s trademarks is subject
      to applicable law.
    - Canyon GBS LLC respects the intellectual property rights of others and expects the
      same in return. Canyon GBS™ and Canyon GBS Common are registered trademarks of
      Canyon GBS LLC, and we are committed to enforcing and protecting our trademarks
      vigorously.
    - The software solution, including services, infrastructure, and code, is offered as a
      Software as a Service (SaaS) by Canyon GBS LLC.
    - Use of this software implies agreement to the license terms and conditions as stated
      in the Elastic License 2.0.

    For more information or inquiries please visit our website at
    https://www.canyongbs.com or contact us via email at legal@canyongbs.com.

</COPYRIGHT>
*/

use Illuminate\Contracts\Http\Kernel;
use Illuminate\Http\Request;

use function Pest\Laravel\get;

use Symfony\Component\HttpFoundation\Response;

it('serves a service worker that deduplicates by notification ID and opens its destination', function (): void {
    get(route('common.browser-notifications.service-worker'))
        ->assertSuccessful()
        ->assertHeader('Service-Worker-Allowed', '/')
        ->assertSee('if (await cache.match(cacheKey))', false)
        ->assertSee('await cache.put(cacheKey', false)
        ->assertSee('tag: payload.tag ?? notificationId', false)
        ->assertSee("const actionUrl = event.notification.data?.action_url ?? '/'", false);
});

// The browser fetches this file while other requests are changing the session, such as an SSO redirect.
it('does not send back a session or CSRF cookie that could replace a newer one', function (): void {
    // Stands in for the multitenancy package's guard, which apps add to `web` and which needs a session.
    app()->bind('Spatie\Multitenancy\Http\Middleware\EnsureValidTenantSession', fn (): object => new class () {
        public function handle(Request $request, Closure $next): mixed
        {
            $request->session();

            return $next($request);
        }
    });

    app()->bind('test.route-group-middleware', fn (): object => new class () {
        public function handle(Request $request, Closure $next): mixed
        {
            $response = $next($request);
            assert($response instanceof Response);
            $response->headers->set('X-Route-Group-Middleware', 'ran');

            return $response;
        }
    });

    app(Kernel::class)
        ->appendMiddlewareToGroup('web', 'Spatie\Multitenancy\Http\Middleware\EnsureValidTenantSession')
        ->appendMiddlewareToGroup('web', 'test.route-group-middleware');

    get(route('common.browser-notifications.service-worker'))
        ->assertSuccessful()
        ->assertHeader('X-Route-Group-Middleware', 'ran')
        ->assertCookieMissing(config()->string('session.cookie'))
        ->assertCookieMissing('XSRF-TOKEN');
});

it('does not serve the service worker when VAPID is not configured', function (): void {
    config()->set('webpush.vapid.private_key', null);

    get(route('common.browser-notifications.service-worker'))->assertNotFound();
});
