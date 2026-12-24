<?php

namespace App\Http\Middleware;

use App\Livewire\Actions\Logout;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Signs out members whose account was deactivated while they were logged in.
 */
class EnsureUserIsActive
{
    public function __construct(private Logout $logout) {}

    /**
     * Handle an incoming request.
     *
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user() && ! $request->user()->is_active) {
            ($this->logout)();

            return redirect()->route('login')
                ->with('status', 'Akun kamu sudah dinonaktifkan. Hubungi BPH jika ini keliru.');
        }

        return $next($request);
    }
}
