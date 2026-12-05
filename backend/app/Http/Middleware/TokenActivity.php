<?php
namespace App\Http\Middleware;
use Closure;
use Illuminate\Http\Request;
use Laravel\Sanctum\PersonalAccessToken;
class TokenActivity {
 public function handle(Request $request, Closure $next) {
 $token=$request->bearerToken();
 $record=$token ? PersonalAccessToken::findToken($token) : null;
 abort_unless($record,401);
 if (($record->last_used_at ?? $record->created_at)->lt(now()->subMinutes(30)) || !$record->tokenable?->is_active) {
 $record->delete(); abort(401,'Token expired or account inactive');
 }
 return $next($request);
 }
}
