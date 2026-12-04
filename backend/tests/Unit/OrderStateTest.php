<?php
require_once __DIR__.'/../../app/Domain/OrderState.php';
use PHPUnit\Framework\TestCase;
use App\Domain\OrderState;
final class OrderStateTest extends TestCase {
 public function testBookedTransitions():void {$this->assertSame(['Received','Cancelled'],OrderState::for('Booked')->next());}
 public function testFinalStates():void {foreach(['Delivered','Cancelled'] as $s)$this->assertSame([],OrderState::for($s)->next());}
 public function testCannotSkipDiagnosis():void {$this->assertNotContains('Ready',OrderState::for('Received')->next());}
 public function testRepairTransitions():void {$this->assertContains('Ready',OrderState::for('Under Repair')->next());}
 public function testUnknownState():void {$this->expectException(InvalidArgumentException::class);OrderState::for('invalid');}
}
