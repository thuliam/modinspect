<?php
declare(strict_types=1);

namespace App\Services\Validation;

final class ValidationRuleRegistry
{
    public function forMatchedName(?string $matchedName): ?CategoryValidationRulesInterface
    {
        // a memory product ("DDR4-3200") has no model number: its bus speed, or a price in the title, must not be read as a processor
        if ($matchedName !== null && preg_match('/\bDDR[345]-\d{3,5}/i', $matchedName) === 1) {
            return null;
        }
        $marker = $matchedName === null ? null : ModelMarker::primary($matchedName);
        return match (ModelMarker::category($marker)) {
            'cpu' => new CpuValidationRules(),
            'gpu' => new GpuValidationRules(),
            default => null,
        };
    }
}
