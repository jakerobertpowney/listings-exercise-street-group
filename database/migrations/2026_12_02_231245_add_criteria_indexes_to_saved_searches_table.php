<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('saved_searches', function (Blueprint $table) {
            // Every listing that goes live is matched against this table
            // (SavedSearch::matchingListing). The region is an exact match and
            // does most of the narrowing; the other criteria are each tested
            // as "is null, or satisfied by the listing".
            $table->index('property_type');
            $table->index('region');
            $table->index('min_bedrooms');
            $table->index('max_price');
        });
    }

    public function down(): void
    {
        Schema::table('saved_searches', function (Blueprint $table) {
            $table->dropIndex(['property_type']);
            $table->dropIndex(['region']);
            $table->dropIndex(['min_bedrooms']);
            $table->dropIndex(['max_price']);
        });
    }
};
