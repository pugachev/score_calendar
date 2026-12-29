<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // いつもの項目（日を開いたときに day_items へコピーされる）
        Schema::create('habits', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->text('title')->comment('暗号化して保存');
            $table->unsignedTinyInteger('points');
            $table->string('repeat_type', 10)->comment('daily / weekday / weekend / date');
            $table->date('on_date')->nullable()->comment('repeat_type=date のときの日付');
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('habits');
    }
};
