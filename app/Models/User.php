<?php

namespace App\Models;

use App\Enums\ContractType;
use App\Enums\Specialty;
use App\Enums\UserRole;
use App\Observers\UserObserver;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;
use Illuminate\Database\Eloquent\Attributes\ObservedBy;

#[ObservedBy([UserObserver::class])]
class User extends Authenticatable
{
    use HasApiTokens, HasFactory, HasUuids, Notifiable, SoftDeletes;

    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'document',
        'role',
        'contract_type',
        'specialty',
        'registration_number',
        'is_active',
        'reset_password',
        'tutorial_seen',
        'avatar_url',
        'face_embedding',
        'rekognition_face_id',
        'biometric_consent_at',
        'deletion_requested_at',
        'fcm_token',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        'face_embedding',
    ];

    protected function casts(): array
    {
        return [
            'password'      => 'hashed',
            'is_active'      => 'boolean',
            'reset_password'  => 'boolean',
            'tutorial_seen'  => 'boolean',
            'face_embedding' => 'array',
            'biometric_consent_at'  => 'datetime',
            'deletion_requested_at' => 'datetime',
            'role'          => UserRole::class,
            'contract_type' => ContractType::class,
            'specialty'     => Specialty::class,
        ];
    }

    public function setNameAttribute(mixed $value): void
    {
        $this->attributes['name'] = trim(mb_strtoupper($value));
    }

    public function setEmailAttribute(mixed $value): void
    {
        $this->attributes['email'] = trim(mb_strtolower($value));
    }

    public function setPhoneAttribute(mixed $value): void
    {
        $this->attributes['phone'] = preg_replace('/\D/', '', $value);
    }

    public function setDocumentAttribute(mixed $value): void
    {
        $this->attributes['document'] = preg_replace('/\D/', '', $value);
    }

    public function shifts(): HasMany
    {
        return $this->hasMany(ShiftAssignment::class, 'collaborator_id');
    }

    public function rates(): HasMany
    {
        return $this->hasMany(ProfessionalRate::class, 'user_id');
    }

    public function checkRecords(): HasMany
    {
        return $this->hasMany(ShiftCheckRecord::class, 'collaborator_id');
    }

    public function unavailabilityGrids(): HasMany
    {
        return $this->hasMany(UnavailabilityGrid::class, 'collaborator_id');
    }

    public function notifications(): HasMany
    {
        return $this->hasMany(Notification::class, 'user_id');
    }

    public function loginLogs(): HasMany
    {
        return $this->hasMany(LoginLog::class, 'user_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::Admin;
    }

    public function hasRole(string $role): bool
    {
        return $this->role?->value === $role;
    }
}
