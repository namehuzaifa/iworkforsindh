<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('push_broadcasts')) {
            return;
        }

        Schema::create('push_broadcasts', function (Blueprint $table) {
            $table->id();
            $table->string('type', 32);
            $table->string('topic', 64);
            $table->string('title');
            $table->text('body');
            // sending, sent, validated (local test, not delivered), failed
            $table->string('status', 16)->default('sending');
            $table->text('error')->nullable();
            $table->unsignedBigInteger('admin_id')->nullable()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('push_broadcasts');
    }
};
