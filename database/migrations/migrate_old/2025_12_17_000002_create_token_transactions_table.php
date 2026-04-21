<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('token_transactions', function (Blueprint $table) {
            $table->id();

            $table->string('user_id')->index();

            // credit: earned/granted/refunded, debit: spent
            $table->bigInteger('amount'); // positive for credit, negative for debit
            $table->string('type', 20); // grant|earn|spend|refund|adjust
            $table->string('reason_code', 60)->index(); // daily_login|share|open_lesson|context_customer_chat|ai_grading|...

            // Idempotency / linkage to external event
            $table->string('ref_type', 60)->nullable(); // e.g. login, share, lesson, chat, grading
            $table->string('ref_id', 120)->nullable();  // e.g. date key, share id, lesson id, message id

            $table->json('meta')->nullable();

            $table->timestamps();

            // Prevent duplicate rewards/spends for same event
            $table->unique(['user_id', 'reason_code', 'ref_type', 'ref_id'], 'token_txn_idempotency');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('token_transactions');
    }
};


