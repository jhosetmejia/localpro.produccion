<?php

namespace App\Http\Controllers;

use App\Http\Requests\loginRequest;
use Illuminate\Support\Facades\Auth;

class loginController extends Controller
{
    public function index(){
        if(Auth::check()){
            return redirect()->route('panel');
        }
        return view('auth.login');
    }

    public function login(loginRequest $request){

        //Validar credenciales
        if(!Auth::validate($request->only('email','password'))){
            return redirect()->to('login')->withErrors('Credenciales incorrectas');
        }

        //Crear una sesión
        $user = Auth::getProvider()->retrieveByCredentials($request->only('email','password')); 
        Auth::login($user);

        // Enlace de recursos que se le comparte al asesor: después de entrar abre esa página, no el panel
        $destino = parse_url((string) session()->pull('url.intended'), PHP_URL_PATH);
        if ($user->asesor && in_array($destino, ['/asesor/ferreterias', '/asesor/estados'], true)) return redirect($destino);

        return redirect()->route('panel')->with('success', '¡Hola, ' . strtok($user->name, ' ') . '! Bienvenido de nuevo 👋');

    }
}
