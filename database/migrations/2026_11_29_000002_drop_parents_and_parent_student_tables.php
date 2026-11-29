<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::dropIfExists('parent_student');
        Schema::dropIfExists('parents');
    }

    public function down(): void
    {
        // Intentionally left empty; old parents and parent_student tables were removed.
    }
};
