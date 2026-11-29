<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('parent_testimonials', function (Blueprint $table): void {
            $table->id();
            $table->string('parent_name', 150);
            $table->string('parent_image', 255)->nullable();
            $table->text('testimonial');
            $table->boolean('is_active')->default(true)->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('parent_testimonials');
    }
};
