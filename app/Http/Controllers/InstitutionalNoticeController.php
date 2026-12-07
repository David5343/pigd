<?php

namespace App\Http\Controllers;

use App\Support\InstitutionalNotice;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InstitutionalNoticeController extends Controller
{
    public function show(): View
    {
        abort_unless(config('institutional_notice.enabled'), 404);

        return view('institutional-notice.show');
    }

    public function accept(Request $request): RedirectResponse
    {
        abort_unless(config('institutional_notice.enabled'), 404);

        $request->validate([
            'accepted' => ['required', 'accepted'],
        ]);

        $request->user()
            ->institutionalNoticeAcceptance()
            ->updateOrCreate([], [
                'notice_hash' => InstitutionalNotice::contentHash(),
                'accepted_at' => now(),
            ]);

        return redirect()->route('dashboard');
    }
}
