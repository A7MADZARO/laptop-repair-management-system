<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
class InvoiceItem extends Model { protected $table='invoice_items'; public $timestamps=false; protected $guarded=['id'];    }
