<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

return new class extends Migration
{
    public function up(): void
    {
        DB::table('products')
            ->where('approval_status', 'pending')
            ->update([
                'status' => true,
                'approval_status' => 'approved',
                'updated_at' => now(),
            ]);
    }

    public function down(): void
    {
        // Previously pending products cannot be safely distinguished from newly approved products.
    }
};
