<?php

namespace App\Models;

use MongoDB\Laravel\Eloquent\Model;

/**
 * One traveler's own packing progress for a trip. Suggested items live on the
 * trip's itinerary, so only what the person changed is stored here.
 *
 * The id is "{trip id}:{user id}", which keeps it to one document per person
 * even when two changes arrive at the same time.
 *
 * @property string $id
 * @property string $trip_id
 * @property int $user_id
 * @property list<string>|null $packed_ids
 * @property list<string>|null $hidden_ids
 * @property list<array{id: string, label: string}>|null $custom_items
 */
class TripPackingChecklist extends Model
{
    protected $connection = 'mongodb';

    protected string $collection = 'trip_packing_checklists';

    /**
     * @var list<string>
     */
    protected $fillable = [
        'trip_id',
        'user_id',
        'packed_ids',
        'hidden_ids',
        'custom_items',
    ];

    /**
     * @var list<string|array<string, int>>
     */
    protected $indexes = [
        ['trip_id' => 1],
    ];
}
