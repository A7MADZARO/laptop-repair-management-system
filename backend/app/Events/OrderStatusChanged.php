<?php
namespace App\Events;
use App\Models\RepairOrder;
class OrderStatusChanged {public function __construct(public RepairOrder $order,public ?string $from,public ?int $actor){}}
