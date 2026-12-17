<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
class AuthController {
 public function register(Request $r) {
 $v=$r->validate(['name'=>'required|string|max:255','email'=>'required|email|unique:users,email','phone'=>'required|string|max:30','password'=>'required|string|min:8|confirmed']);
 $u=User::create(['name'=>$v['name'],'email'=>$v['email'],'phone'=>$v['phone'],'password_hash'=>Hash::make($v['password']),'role'=>'customer','is_active'=>true]);
 $link=URL::temporarySignedRoute('verify-email',now()->addHours(24),['id'=>$u->id]);
 Mail::raw('Verify your account: '.$link,fn($m)=>$m->to($u->email)->subject('Verify your account'));
 return response()->json(['data'=>$u,'message'=>'Check your email to activate your account'],201);
 }
 public function verify(Request $r) {
 abort_unless($r->hasValidSignature(),403);
 $u=User::findOrFail($r->query('id')); $u->update(['email_verified_at'=>now()]);
 return response()->json(['message'=>'Email verified']);
 }
 public function verifyToken(Request $r) {
 $v=$r->validate(['token'=>'required|string|max:2048']);
 $signed=Request::create($v['token'],'GET');
 abort_unless($signed->path()==='api/v1/auth/verify-email' && URL::hasValidSignature($signed),403);
 $u=User::findOrFail($signed->query('id'));$u->update(['email_verified_at'=>now()]);
 return response()->json(['message'=>'Email verified']);
 }
 public function login(Request $r) {
 $v=$r->validate(['email'=>'required|email','password'=>'required|string']);
 $u=User::where('email',$v['email'])->first();
 abort_unless($u && $u->password_hash && Hash::check($v['password'],$u->password_hash),401,'Invalid credentials');
 abort_unless($u->is_active && $u->email_verified_at,403,'Account inactive or unverified');
 return response()->json(['token'=>$u->createToken('api')->plainTextToken,'user'=>$u]);
 }
 public function language(Request $r)
 {
    $user = $r->user();
    abort_unless($user->role === 'customer', 403);
    $input = $r->validate(['preferred_language' => 'required|string|in:ar,en']);
    $user->preferred_language = $input['preferred_language'];
    $user->save();
    return response()->json(['data' => $user]);
 }
 public function me(Request $r){return response()->json(['data'=>$r->user()]);}
 public function logout(Request $r){$r->user()->currentAccessToken()->delete();return response()->noContent();}
}
