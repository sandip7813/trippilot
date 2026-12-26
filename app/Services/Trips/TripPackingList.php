<?php

namespace App\Services\Trips;

use App\Models\Trip;
use App\Models\TripPackingChecklist;
use App\Models\User;
use Illuminate\Support\Str;

/**
 * A traveler's packing checklist: the trip's suggested items plus their own.
 * Every change is a single atomic update, so ticking items quickly never
 * loses one.
 */
class TripPackingList
{
    /**
     * @return list<array{id: string, label: string, is_packed: bool, is_custom: bool}>
     */
    public function items(Trip $trip, User $user): array
    {
        $checklist = $this->find($trip, $user);
        $packedIds = $checklist->packed_ids ?? [];
        $hiddenIds = $checklist->hidden_ids ?? [];
        $items = [];

        foreach ($this->suggestions($trip, $user) as $id => $label) {
            if (! in_array($id, $hiddenIds, true)) {
                $items[$id] = ['id' => $id, 'label' => $label, 'is_packed' => in_array($id, $packedIds, true), 'is_custom' => false];
            }
        }

        foreach ($checklist->custom_items ?? [] as $item) {
            $items[$item['id']] ??= ['id' => $item['id'], 'label' => $item['label'], 'is_packed' => in_array($item['id'], $packedIds, true), 'is_custom' => true];
        }

        return array_values($items);
    }

    /**
     * Adds an item, or brings back a suggestion the traveler removed earlier.
     *
     * @return array{id: string, label: string, is_packed: bool, is_custom: bool}
     */
    public function add(Trip $trip, User $user, string $label): array
    {
        $id = $this->idFor($label);

        $suggestion = $this->suggestions($trip, $user)[$id] ?? null;

        if ($suggestion !== null) {
            $this->change($trip, $user, ['$pull' => ['hidden_ids' => $id]]);

            return ['id' => $id, 'label' => $suggestion, 'is_packed' => false, 'is_custom' => false];
        }

        $this->change($trip, $user, ['$addToSet' => ['custom_items' => ['id' => $id, 'label' => $label]]]);

        return ['id' => $id, 'label' => $label, 'is_packed' => false, 'is_custom' => true];
    }

    public function setPacked(Trip $trip, User $user, string $itemId, bool $isPacked): void
    {
        $this->change($trip, $user, [$isPacked ? '$addToSet' : '$pull' => ['packed_ids' => $itemId]]);
    }

    public function remove(Trip $trip, User $user, string $itemId): void
    {
        $this->change($trip, $user, [
            '$pull' => ['packed_ids' => $itemId, 'custom_items' => ['id' => $itemId]],
            '$addToSet' => ['hidden_ids' => $itemId],
        ]);
    }

    /**
     * Carries a traveler's own changes over to their copy of a trip, with
     * nothing packed yet.
     */
    public function copy(Trip $source, Trip $copy, User $user): void
    {
        $checklist = $this->find($source, $user);

        if ($checklist !== null) {
            $this->change($copy, $user, ['$set' => [
                'custom_items' => $checklist->custom_items ?? [],
                'hidden_ids' => $checklist->hidden_ids ?? [],
            ]]);
        }
    }

    /**
     * The same text always gets the same id, whatever its capitals, so ticks
     * survive when the itinerary is generated again.
     */
    public function idFor(string $label): string
    {
        return md5(Str::lower(Str::squish($label)));
    }

    /**
     * @return array<string, string> labels keyed by item id
     */
    private function suggestions(Trip $trip, User $user): array
    {
        if (! $trip->showsItineraryTo($user)) {
            return [];
        }

        $itinerary = Trip::coerceStructuredArray($trip->getAttribute('itinerary')) ?? [];
        $labels = is_array($itinerary['packing_list'] ?? null) ? $itinerary['packing_list'] : [];
        $suggestions = [];

        foreach ($labels as $label) {
            if (is_scalar($label) && filled($label)) {
                $suggestions[$this->idFor((string) $label)] ??= Str::squish((string) $label);
            }
        }

        return $suggestions;
    }

    private function find(Trip $trip, User $user): ?TripPackingChecklist
    {
        return TripPackingChecklist::query()->find($this->documentId($trip, $user));
    }

    private function documentId(Trip $trip, User $user): string
    {
        return "{$trip->id}:{$user->id}";
    }

    /**
     * @param  array<string, mixed>  $update
     */
    private function change(Trip $trip, User $user, array $update): void
    {
        TripPackingChecklist::query()->toBase()
            ->where('_id', $this->documentId($trip, $user))
            ->update(
                [...$update, '$setOnInsert' => ['trip_id' => (string) $trip->id, 'user_id' => $user->id]],
                ['upsert' => true],
            );
    }
}
