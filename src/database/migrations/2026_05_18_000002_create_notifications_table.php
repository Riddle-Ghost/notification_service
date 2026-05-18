<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('notifications', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('notification_batch_id')->constrained()->cascadeOnDelete();
            $table->unsignedBigInteger('recipient_id');
            $table->string('channel')->index();
            $table->string('priority')->index();
            $table->text('message');
            $table->string('status')->index();
            $table->string('provider_message_id')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamp('dropped_at')->nullable();
            $table->string('drop_reason')->nullable();
            $table->timestamps();

            $table->index('notification_batch_id');
            $table->index('recipient_id');
            $table->index('created_at');
            $table->unique(['notification_batch_id', 'recipient_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notifications');
    }
};
