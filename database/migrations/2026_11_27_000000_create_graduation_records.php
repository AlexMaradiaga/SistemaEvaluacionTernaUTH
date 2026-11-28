<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role', 20)->default('teacher');
        });

        Schema::create('expedients', function (Blueprint $table): void {
            $table->id();
            $table->string('student', 160);
            $table->string('account', 30);
            $table->string('career', 160);
            $table->string('topic', 500);
            $table->string('city', 100);
            $table->date('defense_date')->nullable();
            $table->foreignId('professional_id')->constrained('users');
            $table->foreignId('technical_id')->constrained('users');
            $table->foreignId('jury_id')->nullable()->constrained('users');
            $table->timestamps();
        });

        Schema::create('advisory_sessions', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('expedient_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->foreignId('advisor_id')->constrained('users');
            $table->date('held_on');
            $table->string('starts_at', 5);
            $table->string('ends_at', 5);
            $table->text('review');
            $table->text('observations')->nullable();
            $table->timestamps();
        });

        Schema::create('evaluations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('expedient_id')->constrained()->cascadeOnDelete();
            $table->string('role', 20);
            $table->foreignId('evaluator_id')->constrained('users');
            $table->json('scores');
            $table->unsignedSmallInteger('subtotal')->default(0);
            $table->unsignedInteger('revision')->default(1);
            $table->timestamp('finalized_at')->nullable();
            $table->timestamps();
            $table->unique(['expedient_id', 'role']);
        });

        Schema::create('document_exports', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('expedient_id')->constrained()->cascadeOnDelete();
            $table->string('type', 24);
            $table->string('filename');
            $table->string('drive_item_id');
            $table->text('web_url');
            $table->timestamps();
            $table->unique(['expedient_id', 'filename']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('document_exports');
        Schema::dropIfExists('evaluations');
        Schema::dropIfExists('advisory_sessions');
        Schema::dropIfExists('expedients');
        Schema::table('users', fn (Blueprint $table) => $table->dropColumn('role'));
    }
};
