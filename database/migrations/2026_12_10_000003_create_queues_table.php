<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('queues', function (Blueprint $table) {
            $table->id();
            $table->foreignId('class_id')
                ->constrained('classes')
                ->cascadeOnUpdate()
                ->cascadeOnDelete();
            $table->string('device_token', 64);
            $table->unsignedInteger('queue_number');
            $table->string('formatted_number', 10);
            $table->string('status', 20)->default('waiting');
            $table->string('ticket_image_path')->nullable();
            $table->timestamp('scanned_at');
            $table->timestamp('called_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamp('forfeited_at')->nullable();
            $table->timestamps();

            $table->unique(['class_id', 'queue_number'], 'queues_class_number_unique');
            $table->index(['device_token', 'status'], 'queues_device_status_index');
            $table->index(['class_id', 'status'], 'queues_class_status_index');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('queues');
    }
};
