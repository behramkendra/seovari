<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('rankings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('keyword_id')->constrained()->onDelete('cascade');
            $table->integer('rank');
            $table->integer('page')->default(1);
            $table->text('url')->nullable();
            $table->timestamp('search_date');
            $table->timestamps();
            
            $table->index(['keyword_id', 'search_date']);
            $table->index('rank');
            $table->index('search_date');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('rankings');
    }
};

