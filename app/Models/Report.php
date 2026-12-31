<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Report extends Model
{
    // Reports an admin deletes can be restored; deleted ones disappear everywhere else.
    use HasFactory, SoftDeletes;

    protected $fillable = [
        'title',
        'description',
        'image',
        'status',
        'rejection_reason',
        'user_id',
        'category_id',
        'city_id',
        'district_id',
        'quartier_id',
        'latitude',
        'longitude',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function category()
    {
        return $this->belongsTo(Category::class);
    }

    public function city()
    {
        return $this->belongsTo(City::class);
    }

    public function district()
    {
        return $this->belongsTo(District::class);
    }

    public function quartier()
    {
        return $this->belongsTo(Quartier::class);
    }

    // dossier_id is deliberately not fillable: reports are attached to a case by admins only.
    public function dossier()
    {
        return $this->belongsTo(Dossier::class);
    }

    public function comments()
    {
        return $this->hasMany(ReportComment::class);
    }

    public function visibleComments()
    {
        return $this->hasMany(ReportComment::class)->visible();
    }

    public function likes()
    {
        return $this->hasMany(ReportLike::class);
    }

    public function likedByUsers()
    {
        return $this->belongsToMany(User::class, 'report_likes', 'report_id', 'user_id')
                    ->withTimestamps();
    }

    /** Resolved reports and reports in a case file are part of the record. */
    public function deletableByReporter(): bool
    {
        return ! $this->dossier_id && $this->status !== 'RESOLVED';
    }
}
