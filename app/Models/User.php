<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Traits\HasUuid;
use App\Traits\Uuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Passport\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable, HasUuid;

    protected $fillable = [
        'role_id',
        'cover_picture',
        'profile_picture',
        'first_name',
        'last_name',
        'email_address',
        'email_otp',
        'email_verified_at',
        'phone_country_code',
        'phone_number',
        'phone_otp',
        'phone_verified_at',
        'password',
        'fcm_token',
        'user_settings',
        'status',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'phone_verified_at' => 'datetime',
        'user_settings' => 'array',
    ];

    public function getFullNameAttribute()
    {
        return $this->first_name . ' ' . $this->last_name;
    }

    public function hasRole($role)
    {
        if ($this->role()->where('title', $role)->first()) {
            return true;
        }
        return false;
    }

    public function role()
    {
        return $this->belongsTo(Role::class, 'role_id', 'id');
    }

    public function company()
    {
        return $this->hasOne(UserCompany::class, 'user_id', 'id');
    }

    public function business()
    {
        return $this->hasOne(UserBusiness::class, 'user_id', 'id');
    }

    public function contractor()
    {
        return $this->hasOne(UserContractor::class, 'user_id', 'id');
    }

    public function oAuthAcessToken()
    {
        return $this->hasMany(OAuthAccessToken::class);
    }

    public function states()
    {
        return $this->belongsToMany(State::class, 'user_state_pivot', 'user_id', 'state_id');
    }

    public function services()
    {
        return $this->belongsToMany(Service::class, 'user_service_pivot', 'user_id', 'service_id');
    }
}
