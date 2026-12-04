<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class Setting extends Model { protected $table='settings'; public $timestamps=false; protected $guarded=['id']; protected $primaryKey='key'; public $incrementing=false; protected $keyType='string';   }
