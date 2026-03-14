<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            // Support filtering by category, price, rating, title and deleted_at on all queries
            $table->index(['category', 'price', 'rating_rate', 'title', 'deleted_at']);
        });
    }

    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropIndex(['category', 'price', 'rating_rate', 'title', 'deleted_at']);
        });
    }
};
