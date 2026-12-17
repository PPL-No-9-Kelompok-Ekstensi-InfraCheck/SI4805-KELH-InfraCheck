<?php

namespace App\Models\Concerns;

use App\Models\Report;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Relasi laporan untuk model master yang primary key-nya juga menjadi
 * foreign key pada tabel reports (mis. prioritas, urgensi, status).
 */
trait HasReportsRelation
{
    public function reports(): HasMany
    {
        $key = $this->getKeyName();

        return $this->hasMany(Report::class, $key, $key);
    }
}
