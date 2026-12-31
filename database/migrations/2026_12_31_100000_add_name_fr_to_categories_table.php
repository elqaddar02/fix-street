<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Categories had an English name that the admin labelled "French", with the
 * real French only in the translation files. It gets its own column, filled in
 * for the standard categories.
 */
return new class extends Migration
{
    private const FRENCH = [
        'Pothole' => 'Nid-de-poule',
        'Garbage' => 'Déchets',
        'Broken Light' => 'Éclairage en panne',
        'Flooding' => 'Inondation',
        'Road Damage' => 'Chaussée endommagée',
        'Graffiti' => 'Graffiti',
        'Broken Sidewalk' => 'Trottoir endommagé',
        'Other' => 'Autre',
    ];

    public function up(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->string('name_fr')->nullable()->after('name');
        });

        foreach (self::FRENCH as $name => $french) {
            DB::table('categories')->where('name', $name)->update(['name_fr' => $french]);
        }
    }

    public function down(): void
    {
        Schema::table('categories', function (Blueprint $table) {
            $table->dropColumn('name_fr');
        });
    }
};
