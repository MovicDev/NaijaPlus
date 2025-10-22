<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

class UserController extends Controller
{
    public function createUser(Request $req){
// How to write Select Quary
// First is like Find and Get is like find one 
// Object Relation Model (ORM)

$validator = Validator::make($req->all(), [
    "full_name"=> "required|max:20|min:5",
    "email"=> "required|unique:users",
    "password"=> 'required|min:8|regex:^(?=.*[A-Za-z])(?=.*\d)(?=.*[@$!%*?&])[A-Za-z\d@$!%*?&]{8,}$^',
],
[
    'password'=>"password much contain letters, numbers and special characters"
]
);

if ($validator->fails()) {
    // return $validator->errors();
    return view('home')->with('errors', $validator ->errors());
}
   $user = User::where("email", $req->email)->first();

   if($user){
    return view('home')->with('message', "User Already Exists")->with('status',false);
   }
      $save =  User::create([
            "name"=> $req->full_name,
            "email"=> $req->email,
            'password'=> $req->password,
        ]);
        if ($save) {
            return view('login')->with('message', "Details Saved Successfully")->with('status',true);
        }
        // echo $req->email;
    }
    public function userSignin(Request $req){
        return view("login")->with("message","Login Successfully");
}
}