<?php

namespace Tests\Unit;

use App\Data\Payvoice\PayvoiceChartData;
use App\Enums\PayvoiceRangeEnum;
use PHPUnit\Framework\TestCase;

class PayvoiceChartDataTest extends TestCase
{
    public function test_range_days_are_mapped_correctly(): void
    {
        $this->assertSame(7, PayvoiceRangeEnum::LAST_WEEK->days());
        $this->assertSame(30, PayvoiceRangeEnum::LAST_MONTH->days());
        $this->assertSame(90, PayvoiceRangeEnum::LAST_3_MONTHS->days());
        $this->assertSame(365, PayvoiceRangeEnum::LAST_12_MONTHS->days());
    }

    public function test_from_query_uses_defaults_when_query_is_empty(): void
    {
        $data = PayvoiceChartData::fromQuery(5, []);

        $this->assertSame(5, $data->blog_id);
        $this->assertSame(PayvoiceRangeEnum::LAST_MONTH, $data->range);
        $this->assertTrue($data->hide_bots);
        $this->assertFalse($data->unique_ip);
    }

    public function test_from_query_parses_explicit_filter_values(): void
    {
        $data = PayvoiceChartData::fromQuery(9, [
            'range' => '365d',
            'hide_bots' => '0',
            'unique_ip' => '1',
        ]);

        $this->assertSame(9, $data->blog_id);
        $this->assertSame(PayvoiceRangeEnum::LAST_12_MONTHS, $data->range);
        $this->assertFalse($data->hide_bots);
        $this->assertTrue($data->unique_ip);
    }

    public function test_from_query_falls_back_to_defaults_on_invalid_values(): void
    {
        $data = PayvoiceChartData::fromQuery(1, [
            'range' => 'invalid',
            'hide_bots' => 'not-a-bool',
            'unique_ip' => '',
        ]);

        $this->assertSame(PayvoiceRangeEnum::LAST_MONTH, $data->range);
        $this->assertTrue($data->hide_bots);
        $this->assertFalse($data->unique_ip);
    }
}
