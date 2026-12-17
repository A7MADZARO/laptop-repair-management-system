<?php
namespace App\Http\Controllers;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\{DB,Hash,Mail,URL};
class ActivationController {
 public function invite(Request $r,int $id){
 abort_unless($r->user()->role==='manager',403);
 $u=User::whereIn('role',['staff','technician'])->findOrFail($id);
 abort_unless($u->is_active && $u->email && !$u->password_hash,409);
 $url=URL::temporarySignedRoute('employee.activate',now()->addHours(24),['id'=>$id]);
 Mail::raw('Set your password using this link: '.$url,fn($m)=>$m->to($u->email)->subject('Activate your employee account'));
 return response()->json(['message'=>'Invitation sent']);
 }
 public function form(Request $r,int $id){
 abort_unless($r->hasValidSignature(),403);
 $url=htmlspecialchars($r->fullUrl(),ENT_QUOTES,'UTF-8');
 return response('<!doctype html><html lang="en"><meta charset="utf-8"><title>Activate account</title><h1>Set your password</h1><form method="post" action="'.$url.'"><label>Password <input type="password" name="password" minlength="8" required></label><label>Confirm <input type="password" name="password_confirmation" required></label><button>Activate</button></form></html>');
 }
 public function activate(Request $r,int $id){
 abort_unless($r->hasValidSignature(),403);
 $v=$r->validate(['password'=>'required|string|min:8|confirmed']);
 $roles = $r->routeIs('customer.activate.submit') ? ['customer'] : ['staff','technician'];
 DB::transaction(function()use($id,$v,$roles){
 $u=User::whereIn('role',$roles)->lockForUpdate()->findOrFail($id);
 abort_unless($u->is_active&&!$u->password_hash,409);
 $u->update(['password_hash'=>Hash::make($v['password']),'email_verified_at'=>now()]);
 });
 return response()->json(['message'=>'Account activated']);
 }
}
