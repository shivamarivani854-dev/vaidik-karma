<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // Ticked by the packer, so a half-packed order can be picked up where it was left.
        Schema::table('order_items', fn (Blueprint $t) => $t->boolean('packed')->default(false));
    }

    public function down(): void
    {
        Schema::table('order_items', fn (Blueprint $t) => $t->dropColumn('packed'));
    }
};
