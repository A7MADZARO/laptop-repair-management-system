<?php
namespace App\Domain;
abstract class OrderState {
 abstract public function next(): array;
 public static function for(string $status): self {
 return match($status) {
 'Booked'=>new Booked, 'Received'=>new Received, 'Under Diagnosis'=>new Diagnosis,
 'Waiting for Part'=>new Waiting, 'Under Repair'=>new Repair,
 'Ready','Unrepairable'=>new Pickup, 'Delivered','Cancelled'=>new FinalState,
 default=>throw new \InvalidArgumentException('Unknown status') };
 }
}
class Booked extends OrderState {public function next():array{return ['Received','Cancelled'];}}
class Received extends OrderState {public function next():array{return ['Under Diagnosis','Cancelled'];}}
class Diagnosis extends OrderState {public function next():array{return ['Waiting for Part','Under Repair','Unrepairable','Cancelled'];}}
class Waiting extends OrderState {public function next():array{return ['Under Repair','Cancelled'];}}
class Repair extends OrderState {public function next():array{return ['Waiting for Part','Ready','Unrepairable','Cancelled'];}}
class Pickup extends OrderState {public function next():array{return ['Delivered'];}}
class FinalState extends OrderState {public function next():array{return [];}}
