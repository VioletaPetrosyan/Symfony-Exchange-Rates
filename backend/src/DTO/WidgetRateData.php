<?php

namespace App\DTO;

class WidgetRateData
{
    public function __construct(
        public readonly string $code,
        public readonly string $name,
        public readonly int $nominal,
        public readonly string $value,
        public readonly string $normalizedValue,
        public readonly ?string $previousDayValue,
        public readonly ?string $difference,
        public readonly ?string $differencePercent,
        public readonly string $trend,
        public readonly string $updatedAt,
    ) {}

    public function toArray(): array
    {
        return [
            'code' => $this->code,
            'name' => $this->name,
            'nominal' => $this->nominal,
            'value' => $this->value,
            'normalized_value' => $this->normalizedValue,
            'previous_day_value' => $this->previousDayValue,
            'difference' => $this->difference,
            'difference_percent' => $this->differencePercent,
            'trend' => $this->trend,
            'updated_at' => $this->updatedAt,
        ];
    }
}
