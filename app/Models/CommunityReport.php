<?php

namespace App\Models;

use App\Models\Concerns\IsTransaction;
use Database\Factories\CommunityReportFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class CommunityReport extends Model
{
    /** @use HasFactory<CommunityReportFactory> */
    use HasFactory, IsTransaction;

    public const KIND_LABEL = 'Community Report';

    public const STATUSES = ['pending', 'under_review', 'in_progress', 'resolved', 'rejected', 'cancelled'];

    public const TRANSITIONS = [
        'pending' => ['under_review', 'in_progress', 'resolved', 'rejected'],
        'under_review' => ['in_progress', 'resolved', 'rejected'],
        'in_progress' => ['resolved'],
    ];

    public const CANCELLABLE = ['pending'];

    public const REMARKS_REQUIRED = ['resolved', 'rejected'];

    public const CATEGORIES = [
        'Road and infrastructure', 'Garbage and sanitation', 'Streetlight or electricity',
        'Flooding and drainage', 'Water supply', 'Noise', 'Peace and order', 'Other',
    ];

    // `attachment_path` is set only by the controller after the upload has been validated.
    protected $fillable = ['category', 'title', 'description', 'location'];

    protected function casts(): array
    {
        return ['handled_at' => 'datetime'];
    }

    public function summary(): string
    {
        return $this->title;
    }
}
