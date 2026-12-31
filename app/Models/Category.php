<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Lang;

class Category extends Model
{
    use HasFactory;

    protected $fillable = ['name', 'name_ar'];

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
        // The table has no French column: the standard categories are translated
        // in fr.json, and one an admin added shows the name they gave it.
        if ($locale === 'fr' && Lang::has("category.{$this->name}", 'fr', false)) {
            return __("category.{$this->name}");
        }

        return $this->name;
    }
}
