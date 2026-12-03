<?php

namespace App\Http\Controllers\frontend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class userController extends Controller
{
    public function FrontendRegister(){
        return view('frontend.register');
    }
    public function FrontendRegisterSubmit(Request $request){
        $request->validate([
            'name'=>'required|string|max:255|unique:users,name',
            'email'=>'required|email|max:255|unique:users,email',
            'password'=>'required|min:6|regex:/^(?=.*[a-zA-Z])(?=.*\d)(?=.*[!$#%@]).+$/',
            'profile'=>'required|image|max:2048'
        ]);
    $input=$request->all();
        if($filename=$request->file('profile')){
            $image=$this->moveUpload($filename);
            $input['profile']=$image;
        }
        $input['password']=Hash::make($request->password);
        $res=User::create($input);
        $res->save();
        if($res){
            return redirect('/frontend-login')->with('message', 'Registration successful. Please sign in.');
        }
    }
    public function FrontendLogin(){
        return view('frontend.login');
    }
    public function FrontendLoginSubmit(Request $request){
        $request->validate([
            'name_email'=>'required',
            'password'=>'required'
        ]);
        if (Auth::attempt(['name' => $request->name_email, 'password' => $request->password], $request->boolean('remember'))
            || Auth::attempt(['email' => $request->name_email, 'password' => $request->password], $request->boolean('remember'))) {
            $request->session()->regenerate();
            return Auth::user()->role === 'admin'
                ? redirect('/admin')
                : redirect()->route('getall');
        } else {
            return back()->withErrors(['name_email' => 'Invalid username or email and password.'])->onlyInput('name_email');
        }
    }

    public function FrontendLogout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('getall');
    }

}
