<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Admin invites a counselor by name and email; the counselor opens the
 * emailed link and sets up the account (phone, CNIC, password, profile).
 * Only a hash of the link's token is stored.
 */
return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('counselor_invitations')) {
            return;
        }

        Schema::create('counselor_invitations', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->index();
            $table->char('token_hash', 64)->unique();
            $table->timestamp('expires_at');
            $table->timestamp('accepted_at')->nullable();
            // the account made from the invitation; no foreign key, since the
            // live users table may not support one (see the skilled_labours fix)
            $table->unsignedBigInteger('user_id')->nullable()->index();
            $table->unsignedBigInteger('invited_by')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('counselor_invitations');
    }
};
