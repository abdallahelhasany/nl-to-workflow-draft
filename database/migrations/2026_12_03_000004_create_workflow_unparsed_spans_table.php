<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('workflow_unparsed_spans', function (Blueprint $table) {
            $table->id();
            $table->foreignId('workflow_id')->constrained()->cascadeOnDelete();
            $table->string('text', 500);
            $table->string('reason', 40);
            $table->unsignedInteger('position');
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['workflow_id', 'position']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('workflow_unparsed_spans');
    }
};
