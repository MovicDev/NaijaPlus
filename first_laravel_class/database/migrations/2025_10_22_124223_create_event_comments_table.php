<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        // Drop the table if it exists
        Schema::dropIfExists('event_comments');

        // Create the table with all required fields
        Schema::create('event_comments', function (Blueprint $table) {
            $table->id();
            $table->string('event_id');
            $table->string('user_name');
            $table->string('email');
            $table->text('comment');
            $table->integer('rating')->nullable();
            $table->boolean('is_approved')->default(false);
            $table->timestamps();
            
            // Indexes for better performance
            $table->index('event_id');
            $table->index('is_approved');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('event_comments');
    }
};
