<?php
namespace App\Models;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Laravel\Sanctum\HasApiTokens;
class User extends Authenticatable { use HasApiTokens; public $timestamps=false; protected $fillable=['name','email','phone','password_hash','role','is_active','email_verified_at']; protected $hidden=['password_hash']; protected $casts=['is_active'=>'boolean']; public function getAuthPasswordName(){return 'password_hash';} public function devices(){return $this->hasMany(Device::class,'customer_id');} }
