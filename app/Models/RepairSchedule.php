<?php

namespace App\Models;

use App\Models\Concerns\BelongsToAssignment;
use Illuminate\Database\Eloquent\Model;

class RepairSchedule extends Model
{
    use BelongsToAssignment;

    protected $table = 'repair_schedules';

    protected $primaryKey = 'id_jadwal';

    protected $fillable = [
        'id_penugasan',
        'waktu_mulai',
        'target_selesai',
        'catatan_jadwal',
    ];

    protected function casts(): array
    {
        return [
            'waktu_mulai' => 'datetime',
            'target_selesai' => 'datetime',
        ];
    }
}
