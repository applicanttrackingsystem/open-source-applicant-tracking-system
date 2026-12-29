<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('interviews', function (Blueprint $table): void {
            // The service the candidate was told about before sending. Empty means: do not transcribe.
            $table->string('transcribe', 60)->nullable();
            $table->unsignedTinyInteger('transcribe_tries')->default(0);
            $table->dateTime('transcribed_at')->nullable();
        });

        Schema::table('attachments', function (Blueprint $table): void {
            $table->foreignId('interview_id')->nullable()->constrained()->nullOnDelete();
            $table->longText('transcript')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('attachments', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('interview_id');
            $table->dropColumn('transcript');
        });
        Schema::table('interviews', fn (Blueprint $table) => $table->dropColumn(['transcribe', 'transcribe_tries', 'transcribed_at']));
    }
};
