<?php

namespace App\Models\SocioeconomicBenefits;

use App\Models\Catalogs\Bank;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Beneficiary extends Model
{
    protected $fillable = [
        'inactive_date','inactive_motive','affiliate_status','inactive_reference','modified_by'
    ];
    public function insured(): BelongsTo
    {
        return $this->belongsTo(Insured::class);
    }

    public function credentials(): HasMany
    {
        return $this->hasMany(CredentialBeneficiary::class);
    }

    public function allowsCredentialWithoutCurp(): bool
    {
        return mb_strtoupper(trim((string) $this->name)) === 'R/N'
            && in_array($this->relationship, ['Hijo', 'Hija'], true);
    }

    public function bank(): BelongsTo
    {
        return $this->belongsTo(Bank::class);
    }

    public function tickets()
    {
        return $this->hasMany(Ticket::class);
    }
}
