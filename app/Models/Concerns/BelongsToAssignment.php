<?php

namespace App\Models\Concerns;

use App\Models\Assignment;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Relasi penugasan untuk model yang merujuk kolom id_penugasan.
 */
trait BelongsToAssignment
{
    public function assignment(): BelongsTo
    {
        return $this->belongsTo(Assignment::class, 'id_penugasan', 'id_penugasan');
    }
}
