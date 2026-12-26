<?php

namespace App\Models;

use App\Enums\TripReviewRole;
use Database\Factories\TripReviewFactory;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Support\Carbon;
use MongoDB\Laravel\Eloquent\Model;

/**
 * One traveler's rating of another after an open trip. Reviews outlive the
 * trip, so deleting a trip does not erase its organizer's ratings.
 *
 * @property string $id
 * @property string $trip_id
 * @property int $reviewer_id
 * @property int $reviewee_id
 * @property TripReviewRole $reviewee_role
 * @property int $rating
 * @property string|null $comment
 * @property string|null $reply
 * @property Carbon|null $replied_at
 * @property Carbon|null $reported_at
 * @property string|null $report_reason
 * @property string|null $report_message
 * @property Carbon|null $report_resolved_at
 * @property Carbon|null $hidden_at
 * @property int|null $hidden_by
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
class TripReview extends Model
{
    /** @use HasFactory<TripReviewFactory> */
    use HasFactory;

    protected $connection = 'mongodb';

    protected string $collection = 'trip_reviews';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trip_id',
        'reviewer_id',
        'reviewee_id',
        'reviewee_role',
        'rating',
        'comment',
        'reply',
        'replied_at',
        'reported_at',
        'report_reason',
        'report_message',
        'report_resolved_at',
        'hidden_at',
        'hidden_by',
    ];

    /**
     * @var list<string|array<string, int>>
     */
    protected $indexes = [
        ['trip_id' => 1],
        ['reviewee_id' => 1],
    ];

    protected function casts(): array
    {
        return [
            'reviewer_id' => 'integer',
            'reviewee_id' => 'integer',
            'reviewee_role' => TripReviewRole::class,
            'rating' => 'integer',
            'replied_at' => 'datetime',
            'reported_at' => 'datetime',
            'report_resolved_at' => 'datetime',
            'hidden_at' => 'datetime',
            'hidden_by' => 'integer',
        ];
    }

    protected static function newFactory(): TripReviewFactory
    {
        return TripReviewFactory::new();
    }

    public function isHidden(): bool
    {
        return $this->hidden_at !== null;
    }

    public function isReported(): bool
    {
        return $this->reported_at !== null;
    }

    /**
     * @param  Builder<TripReview>  $query
     * @return Builder<TripReview>
     */
    public function scopeVisible(Builder $query): Builder
    {
        return $query->whereNull('hidden_at');
    }

    /**
     * Reported reviews an admin has not decided on yet.
     *
     * @param  Builder<TripReview>  $query
     * @return Builder<TripReview>
     */
    public function scopeAwaitingModeration(Builder $query): Builder
    {
        return $query->visible()->whereNotNull('reported_at')->whereNull('report_resolved_at');
    }
}
