<?php

namespace App\Domain\Points;

use App\Models\Pandit;

/** TDS may apply above ₹20,000 of benefits in a tax year, so PAN is needed before crossing it. */
class BenefitLimit
{
    public static function reached(Pandit $p, int $points, array $rules): bool
    {
        return Points::benefitThisYear($p) + $points * 100 > $rules['benefit_limit_paise']
            && ! $p->kycDocuments()->whereNotNull('pan_encrypted')->exists();
    }
}
