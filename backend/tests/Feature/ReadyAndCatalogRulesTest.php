<?php

require_once __DIR__.'/OrderContractCase.php';

final class ReadyAndCatalogRulesTest extends OrderContractCase
{
    public function test_order_needs_a_part_or_service_before_ready(): void
    {
        $technician = $this->actor('technician');
        $order = $this->orderFor($this->actor('customer'), 'Under Repair', ['technician_id' => $technician->id]);
        $url = '/api/v1/orders/'.$order->id;
        $this->authenticate($technician);

        $this->patchJson($url.'/status', ['status' => 'Ready'])->assertConflict();
        $this->assertDatabaseHas('repair_orders', ['id' => $order->id, 'status' => 'Under Repair']);

        $this->postJson($url.'/services', ['custom_name' => 'Labour', 'price' => 20])->assertCreated();
        $this->patchJson($url.'/status', ['status' => 'Ready'])->assertOk();
    }

    public function test_duplicate_catalog_names_are_rejected_but_an_item_keeps_its_own_name(): void
    {
        $this->authenticate($this->actor('manager'));
        foreach (['parts' => ['quantity' => 1, 'unit_price' => 5], 'services' => ['approx_price' => 5]] as $path => $fields) {
            $url = '/api/v1/'.$path;
            $first = $this->postJson($url, ['name' => 'Fan'] + $fields)->assertCreated()->json('data.id');
            $second = $this->postJson($url, ['name' => 'Cable'] + $fields)->assertCreated()->json('data.id');

            $this->postJson($url, ['name' => 'Fan'] + $fields)->assertJsonValidationErrors('name');
            $this->putJson($url.'/'.$second, ['name' => 'Fan'] + $fields)->assertJsonValidationErrors('name');
            $this->putJson($url.'/'.$first, ['name' => 'Fan'] + $fields)->assertOk();
        }
    }
}
