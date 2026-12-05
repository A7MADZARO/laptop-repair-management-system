<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class RepairOrder extends Model { protected $table='repair_orders'; public $timestamps=false; protected $guarded=['id'];   public function device(){return $this->belongsTo(Device::class);} public function invoice(){return $this->hasOne(Invoice::class,'order_id');} }
