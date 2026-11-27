<?php

namespace App\Http\Controllers;

use App\Services\ApiTokenService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class PairingController extends Controller
{
    public function regenerate(Request $request, ApiTokenService $tokens): RedirectResponse
    {
        $tokens->regenerate($request->user());

        return redirect()->route('wearable.index')
            ->with('success', 'QR baru dibuat. Scan ulang di ponsel; QR lama tidak berlaku lagi.')
            ->with('showQr', true);
    }
}
