<?php

namespace App\Service;

final class MockTransactionFactory
{
    private const CUSTOMERS = [
        ['Emma Carter', 'Female'],
        ['Liam Johnson', 'Male'],
        ['Olivia Chen', 'Female'],
        ['Noah Williams', 'Male'],
        ['Ava Martin', 'Female'],
        ['Mia Patel', 'Female'],
        ['Ethan Brown', 'Male'],
        ['Sofia Garcia', 'Female'],
        ['Alex Morgan', 'Non-binary'],
        ['Isabella Davis', 'Female'],
    ];

    private const STORES = [
        ['NYC-01', 'New York Central', 'United States', 'Northeast', 'New York'],
        ['LON-02', 'London West End', 'United Kingdom', 'London', 'London'],
        ['TOR-03', 'Toronto Eaton', 'Canada', 'Ontario', 'Toronto'],
        ['SYD-04', 'Sydney Harbour', 'Australia', 'New South Wales', 'Sydney'],
        ['HEL-05', 'Helsinki Centre', 'Finland', 'Uusimaa', 'Helsinki'],
    ];

    private const PRODUCTS = [
        ['P001', 'AeroBook 14 Laptop', 'Electronics', 'Laptops', 899.00, 640.00],
        ['P002', 'Wireless Headphones', 'Electronics', 'Audio', 149.00, 82.00],
        ['P003', 'Smart Fitness Watch', 'Electronics', 'Wearables', 229.00, 138.00],
        ['P004', 'Everyday Backpack', 'Accessories', 'Bags', 79.00, 39.00],
        ['P005', 'Cotton Crew T-Shirt', 'Clothing', 'Tops', 29.00, 11.00],
        ['P006', 'Trail Running Shoes', 'Footwear', 'Running Shoes', 119.00, 65.00],
        ['P007', 'Ceramic Coffee Set', 'Home & Kitchen', 'Kitchenware', 54.00, 27.00],
        ['P008', 'Desk Lamp', 'Home & Kitchen', 'Lighting', 45.00, 21.00],
    ];

    private const REPRESENTATIVES = [
        'Emma Carter',
        'James Wilson',
        'Priya Shah',
        'Lucas Martin',
        'Sofia Garcia',
    ];

    private const PROMOTIONS = ['WELCOME10', 'SPRING25', 'BLACKFRIDAY25', 'LOYALTY15'];

    public function create(int $index): array
    {
        $customer = self::CUSTOMERS[$index % count(self::CUSTOMERS)];
        $store = self::STORES[$index % count(self::STORES)];
        $product = self::PRODUCTS[$index % count(self::PRODUCTS)];
        $quantity = random_int(1, 4);
        $unitPrice = $product[4];
        $discount = [0, 0, 5, 10, 15, 20][random_int(0, 5)];
        $salesAmount = round($quantity * $unitPrice * (1 - $discount / 100), 2);
        $costAmount = round($quantity * $product[5], 2);
        $isReturned = random_int(1, 100) <= 8;
        $orderDate = (new \DateTimeImmutable('2024-01-01'))
            ->modify('+'.($index % 730).' days');
        $age = random_int(18, 75);
        if ($index % 97 === 0) {
            $age = 0;
        }

        return [
            'Transaction_ID' => 'TX-'.($index + 1),
            'Order_ID' => 'O'.str_pad((string) (1000000 + intdiv($index, 2)), 7, '0', STR_PAD_LEFT),
            'Customer_ID' => 'C'.str_pad((string) (10000 + ($index % 250)), 5, '0', STR_PAD_LEFT),
            'Customer_Name' => $customer[0],
            'Customer_Age' => $age,
            'Customer_Gender' => $customer[1],
            'Customer_Segment' => ['New Customer', 'Returning Customer', 'Loyal Customer'][$index % 3],
            'Order_Date' => $orderDate->format('Y-m-d'),
            'Order_Time' => sprintf('%02d:%02d:%02d', random_int(8, 21), random_int(0, 59), random_int(0, 59)),
            'Sales_Channel' => ['Online', 'In-Store', 'Mobile App'][$index % 3],
            'Store_ID' => $store[0],
            'Store_Name' => $store[1],
            'Country' => $store[2],
            'Region' => $store[3],
            'City' => $store[4],
            'Product_ID' => $product[0],
            'Product_Name' => $product[1],
            'Product_Category' => $product[2],
            'Product_Subcategory' => $product[3],
            'Quantity' => $quantity,
            'Unit_Price' => number_format($unitPrice, 2, '.', ''),
            'Discount_Percentage' => $discount,
            'Sales_Amount' => number_format($salesAmount, 2, '.', ''),
            'Cost_Amount' => number_format($costAmount, 2, '.', ''),
            'Profit' => number_format($salesAmount - $costAmount, 2, '.', ''),
            'Payment_Method' => ['Credit Card', 'Debit Card', 'PayPal', 'Cash'][$index % 4],
            'Order_Status' => $isReturned ? 'Returned' : ['Completed', 'Shipped', 'Completed'][$index % 3],
            'Shipping_Method' => ['Standard', 'Express', 'Pickup'][$index % 3],
            'Delivery_Days' => $index % 3 === 2 ? '' : random_int(1, 8),
            'Return_Flag' => $isReturned ? 'Yes' : 'No',
            'Return_Reason' => $isReturned ? ['Damaged', 'Wrong Size', 'Changed Mind'][$index % 3] : '',
            'Sales_Representative' => self::REPRESENTATIVES[$index % count(self::REPRESENTATIVES)],
            'Promotion_Code' => $discount > 0 ? self::PROMOTIONS[$index % count(self::PROMOTIONS)] : '',
            'Customer_Rating' => number_format((float) random_int(1, 5), 1, '.', ''),
            'Inventory_Level' => random_int(0, 100),
            'Order_Year' => $orderDate->format('Y'),
        ];
    }

    /** @return list<string> */
    public static function columns(): array
    {
        return [
            'Transaction_ID', 'Order_ID', 'Customer_ID', 'Customer_Name', 'Customer_Age',
            'Customer_Gender', 'Customer_Segment', 'Order_Date', 'Order_Time', 'Sales_Channel',
            'Store_ID', 'Store_Name', 'Country', 'Region', 'City', 'Product_ID', 'Product_Name',
            'Product_Category', 'Product_Subcategory', 'Quantity', 'Unit_Price',
            'Discount_Percentage', 'Sales_Amount', 'Cost_Amount', 'Profit', 'Payment_Method',
            'Order_Status', 'Shipping_Method', 'Delivery_Days', 'Return_Flag', 'Return_Reason',
            'Sales_Representative', 'Promotion_Code', 'Customer_Rating', 'Inventory_Level', 'Order_Year',
        ];
    }
}
