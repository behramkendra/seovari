<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('keywords', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->string('keyword');
            $table->integer('search_volume')->nullable();
            $table->integer('difficulty')->nullable();
            $table->integer('current_rank')->nullable();
            $table->integer('best_rank')->nullable();
            $table->integer('worst_rank')->nullable();
            $table->boolean('is_active')->default(true);
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['project_id', 'is_active']);
            $table->index('keyword');
            $table->index('current_rank');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('keywords');
    }
};

