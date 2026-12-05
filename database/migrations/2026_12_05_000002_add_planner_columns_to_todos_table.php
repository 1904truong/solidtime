<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('todos', function (Blueprint $table): void {
            // A todo belongs either to a day or to a custom list
            $table->date('date')->nullable()->change();
            $table->string('list_name', 100)->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->jsonb('subtasks')->default('[]');
            $table->string('repeat', 10)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('todos', function (Blueprint $table): void {
            $table->dropColumn(['list_name', 'position', 'subtasks', 'repeat']);
        });
    }
};
