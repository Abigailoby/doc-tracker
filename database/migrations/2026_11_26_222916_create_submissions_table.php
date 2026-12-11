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
        Schema::create('submissions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('tracking_code')->unique();
            $table->string('title');
            $table->string('category');
            $table->text('description')->nullable();
            $table->string('applicant_file_path');
            $table->string('applicant_file_name');
            $table->enum('status', ['submitted', 'in_review', 'revision', 'approved', 'rejected'])
                ->default('submitted');
            $table->text('admin_note')->nullable();
            $table->string('reply_file_path')->nullable();
            $table->string('reply_file_name')->nullable();
            $table->timestamps();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
