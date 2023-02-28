<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Carbon\Carbon;
use App\Models\AuthenticationToken;

class JwtAuthentication
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure(\Illuminate\Http\Request): (\Illuminate\Http\Response|\Illuminate\Http\RedirectResponse)  $next
     * @return \Illuminate\Http\Response|\Illuminate\Http\RedirectResponse
     */
    public function handle(Request $request, Closure $next)
    {
        $token = $request->header('Authorization') ?? null;
        $now = Carbon::now();

        if($token === null){
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenNotFound";
            $res['detail'] = "Authorization Token not found";

            return response($res, 401);
        }

        $retrieve_token = AuthenticationToken::where('token', $token)
            ->first();

        if($retrieve_token === null){
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenInvalid";
            $res['detail'] = "Token is Invalid";

            return response($res, 401);
        }

        if($retrieve_token->expired < $now){
            $res['status_code'] = 401;
            $res['success'] = false;
            $res['error'] = "tokenExpired";
            $res['detail'] = "Token is Expired";

            return response($res, 401);
        }
        
        return $next($request);
    }
}
