<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // その日の項目。項目名と重みはコピーなので、いつもの項目を後で変えても過去は変わらない
        Schema::create('day_items', function (Blueprint $table) {
            $table->id();
            $table->foreignId('day_id')->constrained()->cascadeOnDelete();
            $table->text('title')->comment('暗号化して保存');
            $table->unsignedTinyInteger('points');
            $table->boolean('is_checked')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('day_items');
    }
};
