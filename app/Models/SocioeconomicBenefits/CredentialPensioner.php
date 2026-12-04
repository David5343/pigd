<?php

namespace App\Models\SocioeconomicBenefits;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CredentialPensioner extends Model
{
    public const CREDENTIAL_DEPENDENCY = 'FIDEICOMISO DEL SECTOR POLICIAL';

    protected $appends = ['credential_dependency'];

    public function pensioner(): BelongsTo
    {
        return $this->belongsTo(Pensioner::class);
    }

    public function getCredentialDependencyAttribute(): string
    {
        return self::CREDENTIAL_DEPENDENCY;
    }
}
