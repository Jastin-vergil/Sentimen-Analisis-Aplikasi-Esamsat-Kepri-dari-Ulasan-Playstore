<?php
namespace App\Http\Controllers;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class UserController extends Controller {
    public function showLoginForm()
    {
        return view('auth.login');
    }

    public function login(Request $request) {
        $credential = $request->validate(['email' => 'required|email', 'password' => 'required']);
        if (Auth::attempt($credential, $request->boolean('remember'))) {
            $request->session()->regenerate();
            return redirect()->intended(route('dashboard'));
        }
        return back()->withInput($request->only('email'))->withErrors(['email' => 'Email atau kata sandi salah. Periksa lagi lalu coba masuk.']);
    }

    public function logout(Request $request) {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();
        return redirect()->route('login');
    }
}
