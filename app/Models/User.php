<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * @property int $id
 * @property string $first_name
 * @property string $last_name
 * @property string $name
 * @property string $email
 * @property string|null $mobile_country_code
 * @property string|null $mobile_number
 * @property string|null $avatar_path
 * @property-read string|null $avatar
 * @property string|null $bio
 * @property UserRole $role
 * @property int $credit_balance
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property bool $must_change_password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property array<string, mixed>|null $travel_preferences
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['first_name', 'last_name', 'email', 'mobile_country_code', 'mobile_number', 'bio', 'password', 'role', 'travel_preferences'])]
#[Hidden(['avatar_path', 'password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The accessors to append to the model's array/JSON form.
     *
     * @var list<string>
     */
    protected $appends = ['name', 'avatar'];

    /**
     * The user's full name, derived from their first and last name.
     *
     * @return Attribute<string, never>
     */
    protected function name(): Attribute
    {
        return Attribute::get(fn (): string => trim("{$this->first_name} {$this->last_name}"));
    }

    /**
     * Public URL of the user's profile picture, or null when none was uploaded.
     *
     * @return Attribute<string|null, never>
     */
    protected function avatar(): Attribute
    {
        return Attribute::get(fn (): ?string => filled($this->avatar_path)
            ? Storage::disk('public')->url($this->avatar_path)
            : null);
    }

    /**
     * Remove the stored profile picture and the reviews about the user when
     * they are deleted. Reviews they wrote stay, without their name.
     */
    protected static function booted(): void
    {
        static::deleted(function (User $user): void {
            if (filled($user->avatar_path)) {
                Storage::disk('public')->delete($user->avatar_path);
            }

            TripReview::query()->where('reviewee_id', $user->id)->delete();
        });
    }

    /**
     * Messages this user sent through the contact page.
     *
     * @return HasMany<ContactMessage, $this>
     */
    public function contactMessages(): HasMany
    {
        return $this->hasMany(ContactMessage::class);
    }

    /**
     * Entries in this user's credit ledger.
     *
     * @return HasMany<CreditTransaction, $this>
     */
    public function creditTransactions(): HasMany
    {
        return $this->hasMany(CreditTransaction::class);
    }

    /**
     * @return HasMany<CreditOrder, $this>
     */
    public function creditOrders(): HasMany
    {
        return $this->hasMany(CreditOrder::class);
    }

    /**
     * Publishing an open trip makes the organizer's profile public.
     */
    public function hasPublicProfile(): bool
    {
        return Trip::query()->forUser($this->id)->published()->exists();
    }

    public function isAdmin(): bool
    {
        return $this->role->isAdmin();
    }

    /**
     * Admins and super admins use AI features without spending credits.
     */
    public function isExemptFromCredits(): bool
    {
        return $this->isAdmin();
    }

    public function isSuperAdmin(): bool
    {
        return $this->role->isSuperAdmin();
    }

    /**
     * @return array{label: string|null, lat: float|null, lng: float|null, place_id: string|null}|null
     */
    public function homeCityLocation(): ?array
    {
        $preferences = is_array($this->travel_preferences) ? $this->travel_preferences : [];

        return Trip::normalizeLocation($preferences['home_city'] ?? null);
    }

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'role' => UserRole::class,
            'credit_balance' => 'integer',
            'travel_preferences' => 'array',
        ];
    }
}
