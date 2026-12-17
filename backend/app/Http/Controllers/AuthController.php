<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\Mail;
use Illuminate\Database\UniqueConstraintViolationException;
use App\Models\EmailNotification;
use Illuminate\Support\Facades\Validator;
use Symfony\Component\Mailer\Exception\TransportExceptionInterface;
class AuthController {
 private const RESEND = '/api/v1/auth/resend-verification';
 private const DUPLICATE = 'This email is already registered';

 public function register(Request $r)
 {
    $validator = Validator::make($r->all(), [
        'name'=>'required|string|max:255', 'email'=>'required|email|max:255|unique:users,email',
        'phone'=>'required|string|max:30', 'password'=>'required|string|min:8|confirmed',
    ], ['email.unique'=>self::DUPLICATE]);
    if ($validator->fails()) {
        return $this->validationError($validator->errors()->toArray());
    }
    $v = $validator->validated();
    try {
        $user = User::create([
            'name' => $v['name'], 'phone' => $v['phone'], 'email' => $v['email'],
            'password_hash' => Hash::make($v['password']), 'role' => 'customer', 'is_active' => true,
        ]);
    } catch (UniqueConstraintViolationException $error) {
        return $this->validationError(['email'=>[self::DUPLICATE]]);
    }
    $sent = $this->sendVerification($user);
    return response()->json([
        'data' => $user->toArray() + ['email_verified'=>false],
        'message' => $sent ? 'Check your email to activate your account' : 'Account created. Please request a new verification link.',
        'resend_url' => self::RESEND,
    ], 201);
 }

 private function validationError(array $errors)
 {
    return response()->json(['message'=>'Validation failed','code'=>'VALIDATION_ERROR','errors'=>$errors], 422);
 }

 private function sendVerification(User $user): bool
 {
    $link = URL::temporarySignedRoute('verify-email', now()->addDay(), [
        'id' => $user->id, 'nonce' => bin2hex(random_bytes(12)),
    ]);
    // Retry transport failures only. Do not persist the signed URL.
    $sent = false;
    for ($attempt = 1; $attempt <= 3; $attempt++) {
        try {
            Mail::raw('Verify your account: '.$link, fn ($message) =>
                $message->to($user->email)->subject('Verify your account'));
            $sent = true;
            break;
        } catch (TransportExceptionInterface $error) {
            if ($attempt === 3) {
                break;
            }
        }
    }
    EmailNotification::create([
        'user_id'=>$user->id, 'type'=>'verification', 'attempts'=>$attempt,
        'status'=>$sent ? 'sent' : 'failed', 'sent_at'=>$sent ? now() : null,
    ]);
    return $sent;
 }

 public function resend(Request $request)
 {
    $email = $request->validate(['email' => 'required|email|max:255'])['email'];
    $user = User::where('email', $email)->where('role', 'customer')
        ->whereNotNull('password_hash')->whereNull('email_verified_at')->where('is_active', true)->first();
    if ($user) {
        $this->sendVerification($user);
    }
    return response()->json(['message' => 'If eligible, a verification link will be sent.'], 202);
 }

 public function verify(Request $request)
 {
    if (!$request->hasValidSignature()) {
        // Only a correctly signed, expired URL gets the recovery message.
        abort_unless(URL::hasCorrectSignature($request), 403);
        if (in_array('text/html', $request->getAcceptableContentTypes(), true) && !$request->expectsJson()) {
            $ar = $request->getPreferredLanguage(['en','ar']) === 'ar';
            $title = $ar ? 'انتهت صلاحية الرابط' : 'Link expired';
            $email = $ar ? 'البريد الإلكتروني' : 'Email';
            $button = $ar ? 'إعادة إرسال رابط التحقق' : 'Resend verification link';
            return response('<!doctype html><html lang="'.($ar?'ar':'en').'" dir="'.($ar?'rtl':'ltr').'">'.
                '<meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1">'.
                '<title>'.$title.'</title><h1>'.$title.'</h1><form action="'.self::RESEND.'" method="post">'.
                '<label>'.$email.' <input type="email" name="email" autocomplete="email" required></label> '.
                '<button>'.$button.'</button></form></html>', 403, ['Referrer-Policy'=>'no-referrer']);
        }
        return response()->json([
            'message'=>'Link expired', 'code'=>'VERIFICATION_EXPIRED', 'resend_url'=>self::RESEND,
        ], 403);
    }
    $count = User::whereKey($request->query('id'))->where('role', 'customer')
        ->whereNotNull('password_hash')->where('is_active', true)
        ->whereNull('email_verified_at')->update(['email_verified_at' => now()]);
    abort_unless($count === 1, 409, 'Verification link already used or unavailable');
    return response()->json(['message' => 'Email verified']);
 }

 public function verifyToken(Request $request)
 {
    $token = $request->validate(['token' => 'required|string|max:2048'])['token'];
    $signed = Request::create($token, 'GET');
    abort_unless($signed->path() === 'api/v1/auth/verify-email', 403);
    return $this->verify($signed);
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
