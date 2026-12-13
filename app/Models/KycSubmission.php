<?php
namespace App\Models;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
class KycSubmission extends Model
{
    protected $guarded = ['id'];
    protected $hidden = ['nrc_number', 'document_path', 'farm_photo_path', 'farm_snapshot', 'personal_snapshot'];
    protected function casts(): array { return ['personal_snapshot' => 'encrypted:array', 'farm_snapshot' => 'array', 'nrc_number' => 'encrypted', 'reviewed_at' => 'datetime']; }
    public function farmer(): BelongsTo { return $this->belongsTo(User::class, 'farmer_id'); }
    public function reviewer(): BelongsTo { return $this->belongsTo(User::class, 'reviewed_by'); }
}
