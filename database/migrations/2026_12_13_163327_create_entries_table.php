<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::create('entries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('calendar_id')->constrained()->cascadeOnDelete();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            
            // Tipo: 'event' (con fecha), 'task' (checklist/lista), 'note' (nota libre)
            $table->string('type')->default('event')->index();
            $table->string('title');
            $table->text('content')->nullable();
            $table->text('raw_transcription')->nullable(); // Texto exacto capturado por voz
            $table->string('source')->default('voice');      // voice, photo, manual, google
            
            // Fechas (nullable porque las notas/listas pueden no tener fecha)
            $table->timestamp('starts_at')->nullable()->index();
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_all_day')->default(false);
            $table->string('location')->nullable();
            
            // Funciones estilo TimeTree Premium
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_completed')->default(false);
            $table->timestamp('remind_at')->nullable()->index();
            
            // Sincronización externa
            $table->string('external_event_id')->nullable()->index();
            $table->string('external_provider')->nullable(); // google, outlook
            
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('entries');
    }
};