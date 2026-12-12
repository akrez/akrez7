<?php

namespace App\Data\Payvoice;

use App\Data\Data;
use App\Enums\PayvoiceRangeEnum;
use Illuminate\Validation\Rule;

class PayvoiceChartData extends Data
{
    public function __construct(
        public int $blog_id,
        public PayvoiceRangeEnum $range,
        public bool $hide_bots,
        public bool $unique_ip,
    ) {}

    public static function fromQuery(int $blogId, array $query): self
    {
        $range = PayvoiceRangeEnum::tryFrom((string) ($query['range'] ?? ''))
            ?? PayvoiceRangeEnum::LAST_MONTH;

        return new self(
            blog_id: $blogId,
            range: $range,
            hide_bots: self::parseBool($query['hide_bots'] ?? null, true),
            unique_ip: self::parseBool($query['unique_ip'] ?? null, false),
        );
    }

    private static function parseBool(mixed $value, bool $default): bool
    {
        if ($value === null || $value === '') {
            return $default;
        }

        $parsed = filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);

        return $parsed ?? $default;
    }

    public function rules($context)
    {
        return [
            'blog_id' => ['required', 'int'],
            'range' => ['required', Rule::in(PayvoiceRangeEnum::cases())],
            'hide_bots' => ['required', 'boolean'],
            'unique_ip' => ['required', 'boolean'],
        ];
    }
}
