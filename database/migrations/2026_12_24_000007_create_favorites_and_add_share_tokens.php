<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up()
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('favorite_share_token', 64)->nullable()->unique();
        });

        Schema::create('favorites', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->morphs('favoriteable');
            $table->timestamps();

            $table->unique(
                ['user_id', 'favoriteable_type', 'favoriteable_id'],
                'favorites_user_target_unique'
            );
        });
    }

    public function down()
    {
        Schema::dropIfExists('favorites');

        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['favorite_share_token']);
            $table->dropColumn('favorite_share_token');
        });
    }
};
