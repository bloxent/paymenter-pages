<?php

namespace Paymenter\Extensions\Others\BloxentPages;

use Closure;
use Illuminate\Http\Request;
use Paymenter\Extensions\Others\BloxentPages\Models\Detour;

/** Sends old addresses to their new place. Runs only where the shop itself has nothing. */
class FollowDetours
{
    public function handle(Request $request, Closure $next)
    {
        $detour = Detour::firstWhere('from', Detour::clean($request->path()));
        if (! $detour) {
            return $next($request);
        }
        $detour->increment('used', 1, ['used_at' => now()]);

        return redirect()->to($detour->to, $detour->forever ? 301 : 302);
    }
}
