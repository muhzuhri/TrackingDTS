<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'username',
        'email',
        'password',
        'role',
        'status',
        'is_active',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function customerOrders()
    {
        return $this->hasMany(CustomerOrder::class);
    }

    public function isCustomer(): bool
    {
        return in_array($this->role, ['customer', 'pelanggan']);
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function isPending(): bool
    {
        return in_array($this->status, ['pending', 'pending_manager', 'pending_cs']);
    }

    public function isPendingManager(): bool
    {
        return $this->status === 'pending_manager';
    }

    public function isRejected(): bool
    {
        return $this->status === 'rejected';
    }
}
