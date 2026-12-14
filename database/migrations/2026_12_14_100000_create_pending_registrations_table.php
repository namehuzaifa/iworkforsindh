<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * App sign-ups waiting for their emailed code (the website keeps these in
 * the session). The account is created only when the code is right.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('pending_registrations')) {
            return;
        }

        Schema::create('pending_registrations', function (Blueprint $table) {
            $table->id();
            $table->string('token', 64)->unique();      // sha256 of the token the app holds
            $table->string('email')->index();
            $table->text('data');                       // the form, encrypted (password only as a hash)
            $table->string('code');                     // the 6-digit code, hashed
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('sent_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pending_registrations');
    }
};
