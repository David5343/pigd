<?php

namespace App\Models\SocioeconomicBenefits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CredentialPensionerBeneficiary extends Model
{
    public const CREDENTIAL_DEPENDENCY = 'FIDEICOMISO DEL SECTOR POLICIAL';

    protected $table = 'credential_pensioner_beneficiaries';

    public function pensionerBeneficiary(): BelongsTo
    {
        return $this->belongsTo(PensionerBeneficiary::class,'beneficiary_id');
    }
}
