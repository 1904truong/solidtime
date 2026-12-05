<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('todos', function (Blueprint $table): void {
            $table->text('notes')->nullable();
            $table->string('time', 5)->nullable();
            $table->boolean('remind')->default(false);
            $table->string('color', 10)->nullable();
            $table->string('import_hash', 40)->nullable();
        });

        Schema::create('todo_lists', function (Blueprint $table): void {
            $table->uuid('id')->primary();
            $table->string('name', 100);
            $table->foreignUuid('user_id')->constrained()->cascadeOnDelete();
            $table->foreignUuid('organization_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['user_id', 'organization_id', 'name']);
        });

        $existing = DB::table('todos')->whereNotNull('list_name')
            ->select('list_name', 'user_id', 'organization_id')->distinct()->get();
        foreach ($existing as $row) {
            DB::table('todo_lists')->insert([
                'id' => (string) Str::uuid(),
                'name' => $row->list_name,
                'user_id' => $row->user_id,
                'organization_id' => $row->organization_id,
                'created_at' => now(),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('todo_lists');
        Schema::table('todos', function (Blueprint $table): void {
            $table->dropColumn(['notes', 'time', 'remind', 'color', 'import_hash']);
        });
    }
};
