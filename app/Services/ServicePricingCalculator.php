<?php

namespace App\Services;

use App\Models\Service;
use InvalidArgumentException;

class ServicePricingCalculator
{
    /**
     * Validate that pricing slabs are complete, non-negative, and non-overlapping.
     *
     * @param  array<int, array<string, mixed>>  $slabs
     */
    public static function validateSlabs(array $slabs): void
    {
        if (empty($slabs)) {
            return;
        }

        usort($slabs, fn ($a, $b) => ((float) ($a['min_value'] ?? 0)) <=> ((float) ($b['min_value'] ?? 0)));

        $prevMax = null;
        foreach ($slabs as $idx => $slab) {
            $min = (float) ($slab['min_value'] ?? 0);
            $max = isset($slab['max_value']) && $slab['max_value'] !== '' ? (float) $slab['max_value'] : null;

            if ($min < 0) {
                throw new InvalidArgumentException("Slab #" . ($idx + 1) . ": Minimum value cannot be negative.");
            }
            if ($max !== null && $max <= $min) {
                throw new InvalidArgumentException("Slab #" . ($idx + 1) . ": Maximum value ({$max}) must be greater than minimum value ({$min}).");
            }
            if ($prevMax === null && $idx > 0) {
                throw new InvalidArgumentException("An open-ended slab must be the final range.");
            }
            if ($prevMax !== null && $min < $prevMax) {
                throw new InvalidArgumentException("Slab #" . ($idx + 1) . " overlaps with the previous range (min {$min} < previous max {$prevMax}).");
            }

            $prevMax = $max;
        }
    }

    /**
     * Calculate fee breakdown for a service template using dynamic inputs.
     */
    public function calculate(
        Service $service,
        float $quantityOrMetric = 1,
        ?float $overrideFee = null,
        float $additionalCharges = 0,
        ?float $discountPct = null
    ): array {
        $model = $service->pricing_model ?: 'fixed';
        $slabs = $service->relationLoaded('pricingSlabs')
            ? $service->pricingSlabs
            : $service->pricingSlabs()->get();

        $rawFee = 0.0;

        if ($overrideFee !== null && $service->allow_client_override) {
            $rawFee = max(0, $overrideFee);
        } else {
            switch ($model) {
                case 'hourly':
                    $rawFee = (float) $service->hourly_rate * max(0, $quantityOrMetric);
                    break;

                case 'per_unit':
                case 'quantity':
                    $matched = $slabs->first(function ($s) use ($quantityOrMetric) {
                        $max = $s->max_value !== null ? (float) $s->max_value : INF;

                        return $quantityOrMetric >= (float) $s->min_value && $quantityOrMetric <= $max;
                    });
                    if ($matched) {
                        $rawFee = (float) $matched->flat_fee + ((float) $matched->unit_price * $quantityOrMetric);
                    } else {
                        $rawFee = (float) $service->base_price * max(0, $quantityOrMetric);
                    }
                    break;

                case 'range_slab':
                    $matched = $slabs->first(function ($s) use ($quantityOrMetric) {
                        $max = $s->max_value !== null ? (float) $s->max_value : INF;

                        return $quantityOrMetric >= (float) $s->min_value && $quantityOrMetric <= $max;
                    });
                    $rawFee = $matched
                        ? (float) $matched->flat_fee + ((float) $matched->unit_price * $quantityOrMetric)
                        : (float) $service->base_price;
                    break;

                case 'progressive_slab':
                    $remaining = max(0, $quantityOrMetric);
                    $total = 0.0;
                    foreach ($slabs as $slab) {
                        $min = (float) $slab->min_value;
                        $max = $slab->max_value !== null ? (float) $slab->max_value : INF;
                        if ($remaining <= $min) {
                            break;
                        }
                        $span = min($remaining, $max) - $min;
                        if ($span > 0) {
                            $total += (float) $slab->flat_fee + ($span * (float) $slab->unit_price);
                        }
                    }
                    $rawFee = $slabs->isNotEmpty() ? $total : (float) $service->base_price;
                    break;

                case 'percentage':
                    $rawFee = max(0, $quantityOrMetric) * ((float) $service->percentage_rate / 100);
                    break;

                case 'custom_quote':
                    $rawFee = $overrideFee ?? (float) $service->base_price;
                    break;

                case 'recurring':
                case 'fixed':
                default:
                    $rawFee = (float) $service->base_price;
                    break;
            }
        }

        if ($service->min_charge !== null) {
            $rawFee = max((float) $service->min_charge, $rawFee);
        }
        if ($service->max_charge !== null) {
            $rawFee = min((float) $service->max_charge, $rawFee);
        }

        $subtotal = round($rawFee + max(0, $additionalCharges), 2);
        $effectiveDiscountPct = $discountPct ?? (float) $service->default_discount_pct;
        $discountAmount = round($subtotal * (max(0, min(100, $effectiveDiscountPct)) / 100), 2);
        $netFee = round(max(0, $subtotal - $discountAmount), 2);
        $taxRate = (float) ($service->tax_rate ?? 20.0);
        $taxAmount = round($netFee * ($taxRate / 100), 2);
        $totalFee = round($netFee + $taxAmount, 2);

        $multiplier = match ($service->frequency) {
            'monthly' => 12,
            'quarterly' => 4,
            default => 1,
        };

        return [
            'pricing_model' => $model,
            'quantity_or_metric' => $quantityOrMetric,
            'raw_fee' => round($rawFee, 2),
            'additional_charges' => round(max(0, $additionalCharges), 2),
            'subtotal' => $subtotal,
            'discount_pct' => $effectiveDiscountPct,
            'discount_amount' => $discountAmount,
            'net_fee' => $netFee,
            'tax_rate' => $taxRate,
            'tax_amount' => $taxAmount,
            'total_fee' => $totalFee,
            'annualized_net_fee' => round($netFee * $multiplier, 2),
        ];
    }
}
