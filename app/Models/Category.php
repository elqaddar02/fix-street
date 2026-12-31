<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_fr', 'name_ar'];

    public function reports()
    {
        return $this->hasMany(Report::class);
    }

    public function getDisplayNameAttribute()
    {
        $locale = app()->getLocale();
        if ($locale === 'ar' && $this->name_ar) {
            return $this->name_ar;
        }
        if ($locale === 'fr' && $this->name_fr) {
            return $this->name_fr;
        }
        // No French name given: the standard categories are also translated in
        // fr.json, and any other shows its main name.
        if ($locale === 'fr' && Lang::has("category.{$this->name}", 'fr', false)) {
            return __("category.{$this->name}");
        }

        return $this->name;
    }
}
