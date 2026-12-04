<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Device extends Model { protected $table='devices'; public $timestamps=false; protected $guarded=['id'];  public function customer(){return $this->belongsTo(User::class,'customer_id');} public function orders(){return $this->hasMany(RepairOrder::class);}  }
