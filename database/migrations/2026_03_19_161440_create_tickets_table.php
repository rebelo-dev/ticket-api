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
        Schema::create('tickets', function (Blueprint $table) {
            $table->id();
            $table->string('title');
            $table->text('description');
            $table->string('status')->default('open'); // open | in_progress | closed
            $table->string('priority')->default('medium'); // low | medium | high
            $table->string('category')->default('other'); // account | network | software | hardware | other
            $table->foreignId('user_id')->constrained()->cascadeOnDelete(); // requester
            $table->foreignId('assigned_to')->nullable()->constrained('users')->nullOnDelete(); // agent
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tickets');
    }
};
