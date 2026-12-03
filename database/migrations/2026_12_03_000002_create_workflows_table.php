<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflows', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name', 120);
            $table->string('trigger_kind', 20)->default('event');
            $table->string('trigger_label', 160);
            $table->text('source_text');
            $table->string('language', 8)->default('en');
            $table->string('parser', 30)->default('local');
            $table->string('status', 20)->default('draft')->index();
            $table->decimal('confidence', 4, 3)->nullable();
            $table->json('notes')->nullable();
            $table->timestamp('activated_at')->nullable();
            $table->timestamp('archived_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflows');
    }
};
