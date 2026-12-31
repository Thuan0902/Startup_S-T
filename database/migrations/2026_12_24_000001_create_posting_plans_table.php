<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('posting_plans', function (Blueprint $table) {
            $table->id();
            $table->string('code', 32)->unique();
            $table->string('name', 80);
            $table->unsignedBigInteger('price_vnd')->default(0);
            $table->string('duration_unit', 16);
            $table->unsignedSmallInteger('duration_value')->default(0);
            $table->unsignedInteger('post_limit')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();
        });

        $now = now();
        DB::table('posting_plans')->insert([
            [
                'code' => 'free',
                'name' => 'Free',
                'price_vnd' => 0,
                'duration_unit' => 'days',
                'duration_value' => 0,
                'post_limit' => 0,
                'is_active' => true,
                'sort_order' => 1,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'pro',
                'name' => 'Pro',
                'price_vnd' => 299000,
                'duration_unit' => 'days',
                'duration_value' => 30,
                'post_limit' => 90,
                'is_active' => true,
                'sort_order' => 2,
                'created_at' => $now,
                'updated_at' => $now,
            ],
            [
                'code' => 'plus',
                'name' => 'Plus',
                'price_vnd' => 3200000,
                'duration_unit' => 'years',
                'duration_value' => 1,
                'post_limit' => null,
                'is_active' => true,
                'sort_order' => 3,
                'created_at' => $now,
                'updated_at' => $now,
            ],
        ]);
    }

    public function down(): void
    {
        Schema::dropIfExists('posting_plans');
    }
};
