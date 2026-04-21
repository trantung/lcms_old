<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->enum('status', ['pending', 'processed'])->default('pending')->comment('Trạng thái: pending - chưa xử lý, processed - đã xử lý');
            $table->text('note')->nullable()->comment('Ghi chú khi xử lý');
            $table->timestamp('processed_at')->nullable()->comment('Thời gian xử lý');
            $table->unsignedBigInteger('processed_by')->nullable()->comment('ID người xử lý');
            $table->foreign('processed_by')->references('id')->on('users')->onDelete('set null');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('contacts', function (Blueprint $table) {
            $table->dropForeign(['processed_by']);
            $table->dropColumn(['status', 'note', 'processed_at', 'processed_by']);
        });
    }
};
