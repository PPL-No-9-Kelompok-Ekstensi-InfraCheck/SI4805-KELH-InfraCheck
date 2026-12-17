<?php

namespace App\Models;

use App\Models\Concerns\HasReportsRelation;
use Illuminate\Database\Eloquent\Model;

class Priority extends Model
{
    use HasReportsRelation;

    protected $table = 'priorities';

    protected $primaryKey = 'id_prioritas';

    protected $fillable = [
        'nama_prioritas',
    ];
}
