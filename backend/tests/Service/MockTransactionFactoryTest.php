<?php

namespace App\Tests\Service;

use App\Service\MockTransactionFactory;
use PHPUnit\Framework\TestCase;

final class MockTransactionFactoryTest extends TestCase
{
    public function testGeneratedTransactionsMatchDictionaryColumns(): void
    {
        $transaction = (new MockTransactionFactory())->create(1);

        self::assertSame(MockTransactionFactory::columns(), array_keys($transaction));
        self::assertSame('TX-2', $transaction['Transaction_ID']);
        self::assertSame(substr($transaction['Order_Date'], 0, 4), $transaction['Order_Year']);
    }

    public function testSalesAmountAndProfitMatchQuantityPriceAndCost(): void
    {
        $transaction = (new MockTransactionFactory())->create(2);
        $expectedSales = round(
            (int) $transaction['Quantity']
            * (float) $transaction['Unit_Price']
            * (1 - (float) $transaction['Discount_Percentage'] / 100),
            2,
        );

        self::assertEquals($expectedSales, (float) $transaction['Sales_Amount']);
        self::assertEquals(
            round($expectedSales - (float) $transaction['Cost_Amount'], 2),
            (float) $transaction['Profit'],
        );
    }
}
