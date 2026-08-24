<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Domain\Identity\Services\AccessService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class ContextController extends Controller
{
    /**
     * Ganti outlet aktif. Outlet di luar scope user ditolak.
     */
    public function update(Request $request, AccessService $access): RedirectResponse
    {
        $validated = $request->validate([
            'outlet_id' => ['required', 'uuid'],
        ]);

        if (! $access->canAccessOutlet($request->user(), $validated['outlet_id'])) {
            abort(403, 'Anda tidak memiliki akses ke outlet ini.');
        }

        $request->session()->put('context.outlet_id', $validated['outlet_id']);

        return back();
    }
}
