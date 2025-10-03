<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('seo_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('project_id')->constrained()->onDelete('cascade');
            $table->string('url');
            $table->integer('seo_score');
            $table->json('meta_analysis')->nullable();
            $table->json('heading_analysis')->nullable();
            $table->json('content_analysis')->nullable();
            $table->json('technical_analysis')->nullable();
            $table->json('image_analysis')->nullable();
            $table->json('url_analysis')->nullable();
            $table->json('schema_analysis')->nullable();
            $table->json('performance_analysis')->nullable();
            $table->json('mobile_analysis')->nullable();
            $table->timestamps();
            $table->softDeletes();
            
            $table->index(['project_id', 'created_at']);
            $table->index('seo_score');
            $table->index('url');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('seo_reports');
    }
};

