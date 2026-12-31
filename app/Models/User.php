<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Contracts\Translation\HasLocalePreference;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable implements HasLocalePreference, MustVerifyEmail
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * The attributes that are mass assignable.
     *
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'is_admin',
        'active',
    ];

    /**
     * The attributes that should be hidden for serialization.
     *
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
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
            'is_admin' => 'boolean',
            'active' => 'boolean',
        ];
    }

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function preferredLocale(): ?string
    {
        return $this->locale;
    }

    public function likedReports()
    {
        return $this->belongsToMany(Report::class, 'report_likes', 'user_id', 'report_id')
                    ->withTimestamps();
    }

    public function sendEmailVerificationNotification(): void
    {
        $notification = new \Illuminate\Auth\Notifications\VerifyEmail;
        $notification->locale(app()->getLocale());
        $this->notify($notification);
    }

    public function sendPasswordResetNotification($token): void
    {
        $notification = new \Illuminate\Auth\Notifications\ResetPassword($token);
        $notification->locale(app()->getLocale());
        $this->notify($notification);
    }
}
