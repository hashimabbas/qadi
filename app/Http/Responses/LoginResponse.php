<?php

declare(strict_types=1);

namespace App\Http\Responses;

use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Laravel\Fortify\Contracts\LoginResponse as LoginResponseContract;

/**
 * Where a successful login lands.
 *
 * Fortify ships everyone to `config('fortify.home')`, the starter kit's
 * placeholder dashboard. Staff who sign in from the storefront's account
 * icon want the back office, and the panel rides the same `web` guard, so
 * they are already authenticated there — only the destination was wrong.
 */
class LoginResponse implements LoginResponseContract
{
    public function toResponse($request): RedirectResponse|JsonResponse
    {
        $destination = $this->destinationFor($request);

        if ($request->wantsJson()) {
            return new JsonResponse(['two_factor' => false, 'redirect' => $destination]);
        }

        // An intended URL means the visitor was bounced off a page they asked
        // for; honour that before any default of ours.
        return redirect()->intended($destination);
    }

    private function destinationFor(Request $request): string
    {
        $user = $request->user();

        if ($user instanceof User && $user->canAccessPanel(Filament::getPanel('admin'))) {
            return Filament::getPanel('admin')->getUrl();
        }

        return config('fortify.home');
    }
}
