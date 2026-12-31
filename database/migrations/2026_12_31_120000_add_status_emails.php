<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            // Set while a status change waits to be emailed; see StatusEmails.
            $table->timestamp('status_email_due_at')->nullable()->index();
            $table->string('status_before_email', 20)->nullable();
        });

        Schema::table('users', function (Blueprint $table) {
            // The language the person last used the site in, for emails.
            $table->string('locale', 5)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('reports', function (Blueprint $table) {
            $table->dropIndex(['status_email_due_at']);
            $table->dropColumn(['status_email_due_at', 'status_before_email']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn('locale');
        });
    }
};
