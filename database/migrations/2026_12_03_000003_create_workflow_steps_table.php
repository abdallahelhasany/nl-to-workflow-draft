<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_steps', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->unsignedInteger('position');
            $table->string('type', 20);
            $table->string('title', 160);
            $table->json('config')->nullable();
            $table->decimal('confidence', 4, 3)->nullable();
            $table->boolean('needs_review')->default(false);
            $table->string('review_note', 200)->nullable();
            $table->text('source_text')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_steps');
    }
};
