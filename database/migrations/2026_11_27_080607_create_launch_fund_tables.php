<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('launch_funds', function (Blueprint $table) {
            $table->id();
            $table->string('name', 100);
            $table->decimal('target_amount', 12, 2);
            $table->unsignedTinyInteger('set_aside_percent')->default(10);
            $table->timestamps();
        });

        Schema::create('fund_contributions', function (Blueprint $table) {
            $table->id();
            $table->string('month', 7)->unique();
            $table->decimal('amount', 12, 2);
            $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fund_contributions');
        Schema::dropIfExists('launch_funds');
    }
};