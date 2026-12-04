<?php

namespace App\Models\SocioeconomicBenefits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PensionerBeneficiary extends Model
{
    protected $table = 'pensioner_beneficiaries';
    protected $primaryKey = 'id';
    public function pensioner(): BelongsTo
    {
        return $this->belongsTo(Pensioner::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(CredentialPensionerBeneficiary::class, 'beneficiary_id');
    }

    public function allowsCredentialWithoutCurp(): bool
    {
        return mb_strtoupper(trim((string) $this->name)) === 'R/N'
            && in_array($this->relationship, ['Hijo', 'Hija'], true);
    }
}
