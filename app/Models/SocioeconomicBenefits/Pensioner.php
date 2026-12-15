<?php

namespace App\Models\SocioeconomicBenefits;

use App\Models\Catalogs\County;
use App\Models\Catalogs\PensionType;
use App\Models\Catalogs\Subdependency;
use App\Models\Catalogs\WorkRisk;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pensioner extends Model
{
    protected $fillable = [
        'subdependency_id',
        'county_id',
        'pension_types_id',
        'work_risks_id',
        'noi_number',
        'file_number',
        'start_date',
        'observations',
        'last_name_1',
        'last_name_2',
        'name',
        'birthday',
        'sex',
        'marital_status',
        'rfc',
        'curp',
        'phone',
        'email',
        'address',
        'inactive_date',
        'inactive_motive',
        'photo',
        'signature',
        'status',
        'modified_by',
    ];

    public function subdependency(): BelongsTo
    {
        return $this->belongsTo(Subdependency::class);
    }

    public function county(): BelongsTo
    {
        return $this->belongsTo(County::class, 'county_id');
    }

    public function pensionType(): BelongsTo
    {
        return $this->belongsTo(PensionType::class, 'pension_types_id');
    }

    public function workRisks(): BelongsTo
    {
        return $this->belongsTo(WorkRisk::class, 'work_risks_id');
    }

    public function beneficiaries(): HasMany
    {
        return $this->hasMany(PensionerBeneficiary::class);
    }

    public function credentialPensioners(): HasMany
    {
        return $this->hasMany(CredentialPensioner::class);
    }
}
