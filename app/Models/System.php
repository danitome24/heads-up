<?php

namespace App\Models;

use App\Enums\IncidentStatus;
use App\Enums\MaintenanceStatus;
use App\Enums\SystemStatus;
use Database\Factories\SystemFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Carbon;

/**
 * @property int $id
 * @property string $name
 * @property string|null $description
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'description'])]
class System extends Model
{
    /** @use HasFactory<SystemFactory> */
    use HasFactory;

    /**
     * The users who belong to the system's team.
     *
     * @return BelongsToMany<User, $this>
     */
    public function members(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'system_members')->withTimestamps();
    }

    /**
     * Whether the given user is a member of the system.
     */
    public function hasMember(User $user): bool
    {
        return $this->members()->whereKey($user->getKey())->exists();
    }

    /**
     * The users subscribed to the system.
     *
     * @return BelongsToMany<User, $this>
     */
    public function userSubscribers(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'subscriptions', 'system_id', 'subscriber_user_id')->withTimestamps();
    }

    /**
     * The systems subscribed to the system (its system subscribers).
     *
     * @return BelongsToMany<System, $this>
     */
    public function systemSubscribers(): BelongsToMany
    {
        return $this->belongsToMany(System::class, 'subscriptions', 'system_id', 'subscriber_system_id')->withTimestamps();
    }

    /**
     * The systems this system is subscribed to.
     *
     * @return BelongsToMany<System, $this>
     */
    public function subscribedTo(): BelongsToMany
    {
        return $this->belongsToMany(System::class, 'subscriptions', 'subscriber_system_id', 'system_id')->withTimestamps();
    }

    /**
     * Whether the given user is subscribed to the system.
     */
    public function hasUserSubscriber(User $user): bool
    {
        return $this->userSubscribers()->whereKey($user->getKey())->exists();
    }

    /**
     * Every incident published on the system, open or resolved.
     *
     * @return HasMany<Incident, $this>
     */
    public function incidents(): HasMany
    {
        return $this->hasMany(Incident::class);
    }

    /**
     * The system's open incident, if any. There is at most one.
     *
     * @return HasOne<Incident, $this>
     */
    public function openIncident(): HasOne
    {
        return $this->hasOne(Incident::class)->where('status', IncidentStatus::Open);
    }

    /**
     * The maintenances published on the system, ongoing and history.
     *
     * @return HasMany<Maintenance, $this>
     */
    public function maintenances(): HasMany
    {
        return $this->hasMany(Maintenance::class);
    }

    /**
     * Load what the system's status is derived from, so listing many systems takes one query.
     *
     * @param  Builder<self>  $query
     */
    public function scopeWithStatus(Builder $query): void
    {
        $query->withExists([
            'openIncident as has_open_incident',
            'maintenances as has_maintenance_in_progress' => fn ($query) => $query->where('status', MaintenanceStatus::InProgress),
        ]);
    }

    /**
     * The system's current status: the only place it is derived. Uses what `withStatus()` loaded, or queries it.
     */
    public function status(): SystemStatus
    {
        $attributes = $this->getAttributes();

        return SystemStatus::derive(
            (bool) ($attributes['has_open_incident'] ?? $this->openIncident()->exists()),
            (bool) ($attributes['has_maintenance_in_progress']
                ?? $this->maintenances()->where('status', MaintenanceStatus::InProgress)->exists()),
        );
    }

    /**
     * What anyone, logged in or not, may see of a system: never its members.
     *
     * @return array{id: int, name: string, description: string|null, status: string}
     */
    public function toStatusArray(): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'status' => $this->status()->value,
        ];
    }
}
