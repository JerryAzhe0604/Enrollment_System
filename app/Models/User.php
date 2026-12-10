<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'phone'])]
#[Hidden(['password', 'remember_token', 'auth_version'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    public const ROLES = ['admin', 'lecturer', 'student'];
    public const STATUSES = ['active', 'inactive'];
    protected $attributes = ['account_status' => 'active'];

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'password_set_at' => 'datetime',
            'enrollment_eligible' => 'boolean',
            'auth_version' => 'integer',
        ];
    }
    public function accountChanges()
    {
        return $this->hasMany(AccountChangeLog::class, 'subject_user_id');
    }

    public function administrativeChanges()
    {
        return $this->hasMany(AccountChangeLog::class, 'actor_id');
    }

    public function isAdmin(): bool
    {
        return $this->role === 'admin' && $this->account_status === 'active';
    }
}
