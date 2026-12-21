<?php
namespace App\Http\Controllers\Auth;
use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
class LoginController extends Controller {
 public function create(){return view('auth.login');}
 public function store(Request $request){$credentials=$request->validate(['email'=>['required','email'],'password'=>['required','string']]);if(!Auth::attempt($credentials,$request->boolean('remember')))throw ValidationException::withMessages(['email'=>'Thông tin đăng nhập không hợp lệ.']);$request->session()->regenerate();return redirect()->intended('/');}
 public function destroy(Request $request){Auth::logout();$request->session()->invalidate();$request->session()->regenerateToken();return redirect('/');}
}
