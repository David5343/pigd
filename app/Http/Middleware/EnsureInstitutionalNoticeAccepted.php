<?php

namespace App\Http\Middleware;

use App\Support\InstitutionalNotice;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureInstitutionalNoticeAccepted
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! config('institutional_notice.enabled')) {
            return $next($request);
        }

        $acceptance = $request->user()?->institutionalNoticeAcceptance;

        if (
            $acceptance
            && hash_equals($acceptance->notice_hash, InstitutionalNotice::contentHash())
        ) {
            return $next($request);
        }

        return redirect()->route('institutional-notice.show');
    }
}
