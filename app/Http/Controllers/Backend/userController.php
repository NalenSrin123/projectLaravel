<?php

namespace App\Http\Controllers\Backend;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class userController extends Controller
{
 
    public function Register(){
        return view('Backend.register');
    }
    public function RegisterSubmit(Request $request){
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
            return redirect('/signin')->with('message', 'Registration successful. Please sign in.');
        }
    }
    public function SignIn(){
        return view('Backend.login');
    }
    public function SignInSubmit(Request $request){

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
    public function Logout(){
        Auth::logout();
        return redirect('/signin');
    }
    public function editProfile(User $user){
        return view('Backend.edit-profile',compact('user'));
    }
    public function editProfileSubmit(Request $request, User $user){
        $input=$request->all();
        if($filename=$request->file('profile')){
            $image=$this->moveUpload($filename);
            $input['profile']=$image;
        }
        $user->update($input);
        $user->save();
        return redirect('/admin');
    }

}
