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
        Auth::login($user, $request->boolean('recordar')); // "Mantener sesión iniciada": ver config/auth.php (remember)

        // 2026-12-30 (Jhoset): si llegó por una página que le compartieron (botón Compartir del panel), entra directo a esa página
        $destino = (string) session()->pull('url.intended');
        parse_str((string) parse_url($destino, PHP_URL_QUERY), $q);
        if (($q['compartido'] ?? '') === '1' && parse_url($destino, PHP_URL_HOST) === $request->getHost()) {
            return redirect()->to($destino);
        }

        return redirect()->route('panel')->with('success', '¡Hola, ' . strtok($user->name, ' ') . '! Bienvenido de nuevo 👋');

    }
}
