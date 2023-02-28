<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Carbon\Carbon;
use Session;

use App\Models\Admin;
use App\Models\AuthenticationToken;

class DocumentationController extends Controller
{
    public function loginProcess(Request $request){
        $email = $request->input('email');
        $data = Admin::where('email', $email)
            ->where('status', 1)
            ->first();
        
        if($data === null){
            return redirect('/')->with('gagal','Account data not found.');
        }

        if($request->input('password') != null){ 
            $decrypt = Hash::check($request->input('password'), $data->password);

            if($decrypt){ 
                $data = Admin::where('email', $email)
                    ->select([
                        'id_user',
                        'email',
                        'created_at',
                        'updated_at'
                    ])->first();
                    
                $str_token = Str::random(100);
                $expired = Carbon::now()->endOfDay();

                $auth_token = new AuthenticationToken();
                $auth_token->user_auth = "api";
                $auth_token->token = $str_token;
                $auth_token->expired = $expired;
                $auth_token->save();

                AuthenticationToken::where('user_auth', 'api')
                    ->where('expired', '<=', $expired->copy()->subDays(3))
                    ->delete();

                Session::put('id_user', $data->id_user);
                Session::put('role', 'Founder');
                Session::put('login', TRUE);
                Session::put('token', $str_token);

                return redirect('/api/documentation')->with('sukses','Welcome to SaaS Studio API.');
            }else{
                Session::flush();
                return redirect('/')->with('gagal','Wrong password.');
            }
        }else{
            return redirect('/')->with('gagal','Password is required.');
        }
    }

    public function login(){
        if(Session::has('login')){
            return redirect('/api/documentation');
        }else{
            return view('login');
        }
    }

    public function logout(){
        Session::flush();
        return redirect('/')->with('alert','Logout successful.');
    }
}
