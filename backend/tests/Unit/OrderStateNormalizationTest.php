<?php

use App\Domain\OrderState;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

final class OrderStateNormalizationTest extends TestCase
{
    public static function inputs(): array
    {
        return [
            [' booked ', 'Booked'], ['RECEIVED', 'Received'], ["\tunder_diagnosis\n", 'Under Diagnosis'],
            ['waiting_FOR_part', 'Waiting for Part'], [' Waiting For Part ', 'Waiting for Part'],
            ['uNdEr rEpAir', 'Under Repair'], ['ready', 'Ready'], ['UNREPAIRABLE', 'Unrepairable'],
            ['delivered', 'Delivered'], ['cancelled', 'Cancelled'],
        ];
    }

    #[DataProvider('inputs')]
    public function test_normalization_is_canonical_and_idempotent(string $input, string $expected): void
    {
        self::assertSame($expected, OrderState::normalize($input));
        self::assertSame($expected, OrderState::normalize($expected));
        self::assertInstanceOf(OrderState::class, OrderState::for($expected));
    }
}
