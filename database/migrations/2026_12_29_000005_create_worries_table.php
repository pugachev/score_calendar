<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // まだ流していないモヤモヤだけが入る。流したら行ごと削除する
        Schema::create('worries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('day_id')->constrained()->cascadeOnDelete();
            $table->text('body')->comment('暗号化して保存');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('worries');
    }
};
