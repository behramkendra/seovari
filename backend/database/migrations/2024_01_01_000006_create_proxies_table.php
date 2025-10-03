<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('proxies', function (Blueprint $table) {
            $table->id();
            $table->string('host');
            $table->integer('port');
            $table->string('username')->nullable();
            $table->string('password')->nullable();
            $table->enum('type', ['http', 'https', 'socks4', 'socks5'])->default('http');
            $table->string('country', 2)->nullable();
            $table->boolean('is_active')->default(true);
            $table->decimal('success_rate', 5, 2)->default(0);
            $table->timestamp('last_used')->nullable();
            $table->integer('failure_count')->default(0);
            $table->timestamps();
            
            $table->index(['is_active', 'success_rate']);
            $table->index('country');
            $table->index('type');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('proxies');
    }
};

