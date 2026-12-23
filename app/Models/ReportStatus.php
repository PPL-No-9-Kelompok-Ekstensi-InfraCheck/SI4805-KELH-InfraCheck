<?php

namespace App\Models;

use App\Models\Concerns\HasReportsRelation;
use Illuminate\Database\Eloquent\Model;

class ReportStatus extends Model
{
    use HasReportsRelation;

    protected $table = 'report_statuses';

    protected $primaryKey = 'id_status';

    protected $fillable = [
        'nama_status',
    ];

    public function statusHistories()
    {
        return $this->hasMany(StatusHistory::class, 'id_status', 'id_status');
    }
}
