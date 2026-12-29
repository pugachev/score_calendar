<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->unsignedTinyInteger('pass_score')->default(5)->comment('合格点');
            $table->boolean('monthly_mail_enabled')->default(true)->comment('月次メールを受け取るか');
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn(['pass_score', 'monthly_mail_enabled']);
        });
    }
};
