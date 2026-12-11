<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
class AuthController {
    public function register(Request $r) {
        $data = $r->validate(['name'=>'required|string|max:100','email'=>'required|email|max:254|unique:users,email','password'=>'required|string|min:12|max:72']);
        if (strlen($data['password']) > 72) throw ValidationException::withMessages(['password'=>['Password must not exceed 72 bytes.']]);
        $data['password'] = Hash::make($data['password']);
        $user = User::create($data);
        return response()->json(['id'=>$user->id],201);
    }
    public function login(Request $r) {
        $data = $r->validate(['email'=>'required|email|max:254','password'=>'required|string|max:72']);
        $user = User::where('email',$data['email'])->first();
        if (strlen($data['password']) > 72 || !$user || !Hash::check($data['password'],$user->password)) throw ValidationException::withMessages(['email'=>['Invalid credentials.']]);
        return response()->json(['token'=>$user->createToken('api', ['*'], now()->addDay())->plainTextToken,'token_type'=>'Bearer']);
    }
    public function logout(Request $r) { $r->user()->currentAccessToken()->delete(); return response()->noContent(); }
}
