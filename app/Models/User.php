<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;
class User extends Authenticatable
{  

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
    'full_name',
    'email',
    'username',
    'password',
    'phone',
];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
      protected $hidden = [
    'password',
    'remember_token',
    'parent_pin_hash',
];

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
        ];
    }
    //to return account 
public function childProfile(): HasOne
{
    return $this->hasOne(Child::class);
}
public function specialistProfile(): HasOne
{
    return $this->hasOne(Specialist::class);
}


public function children(): BelongsToMany
{
    return $this->belongsToMany(Child::class, 'parent_child', 'parent_id', 'child_id')
        ->withTimestamps();
}
   //notfication
   public function sentMessages(): HasMany
{
    return $this->hasMany(Message::class, 'sender_id');
}

public function receivedMessages(): HasMany
{
    return $this->hasMany(Message::class, 'receiver_id');
}

public function memoNotifications(): HasMany
{
    return $this->hasMany(Notification::class);
} 
//subsecription
public function subscriptions(): HasMany
{
    return $this->hasMany(Subscription::class);
}

public function paidSubscriptions(): HasMany
{
    return $this->hasMany(Subscription::class, 'paid_by');
}
}
