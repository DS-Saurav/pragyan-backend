<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('parent_testimonials') || Schema::hasColumn('parent_testimonials', 'student_id')) {
            return;
        }

        Schema::table('parent_testimonials', function (Blueprint $table): void {
            $table->foreignId('student_id')
                ->nullable()
                ->after('id')
                ->constrained('students')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('parent_testimonials') || ! Schema::hasColumn('parent_testimonials', 'student_id')) {
            return;
        }

        Schema::table('parent_testimonials', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('student_id');
        });
    }
};
