<?php

namespace App\Models;

use App\Models\Concerns\HasReportsRelation;
use Illuminate\Database\Eloquent\Model;

class UrgencyLevel extends Model
{
    use HasReportsRelation;

    protected $table = 'urgency_levels';

    protected $primaryKey = 'id_urgensi';

    protected $fillable = [
        'nama_urgensi',
    ];
}
