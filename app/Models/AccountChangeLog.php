<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AccountChangeLog extends Model
{
    public $timestamps = false;
    protected $guarded = ['id'];

    protected function casts(): array
    {
        return [
            'old_values' => 'array',
            'new_values' => 'array',
            'created_at' => 'datetime',
        ];
    }

    public function actor()
    {
        return $this->belongsTo(User::class, 'actor_id');
    }

    public function subject()
    {
        return $this->belongsTo(User::class, 'subject_user_id');
    }
    protected static function booted(): void
    {
        static::updating(fn() => throw new \LogicException('Account history is append-only.'));
        static::deleting(fn() => throw new \LogicException('Account history cannot be deleted through the application.'));
    }
}
