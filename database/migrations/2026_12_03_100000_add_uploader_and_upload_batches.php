<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Quién subió cada adjunto y los grupos de avisos de subida.
 *
 * `attachments` no guardaba el autor, así que el panel no podía distinguir una foto
 * subida por ventas de una subida por un administrador. `uploaded_by_id` queda nulable
 * porque los adjuntos viejos no tienen dueño conocido.
 *
 * `attachment_upload_batches` agrupa las subidas de una misma persona dentro de una
 * ventana de minutos: si sube cuatro fotos seguidas se avisa una vez, no cuatro.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('attachments', function (Blueprint $table) {
            $table->foreignId('uploaded_by_id')->nullable()->after('size')
                ->constrained('users')->nullOnDelete();
            // Cuándo se avisó de esta subida: sin esto, el archivo se escribe DESPUÉS
            // de crear la fila y el aviso se dispararía dos veces (al crear y al
            // completar el mime desde el disco).
            $table->timestamp('upload_notified_at')->nullable()->after('uploaded_by_id');
        });

        Schema::create('attachment_upload_batches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('uploader_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('uploader_name');
            $table->unsignedSmallInteger('count')->default(0);
            // Dónde se subieron: [{type, label}] sin nombres de clientes.
            $table->json('places')->nullable();
            // id de usuario => id de la notificación en `notifications`, para poder
            // actualizar el mismo aviso cuando llega otra foto.
            $table->json('notified_users')->nullable();
            $table->timestamp('first_at')->nullable();
            $table->timestamp('last_at')->nullable();
            $table->timestamps();

            $table->index(['uploader_id', 'last_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('attachment_upload_batches');

        Schema::table('attachments', function (Blueprint $table) {
            $table->dropColumn('upload_notified_at');
            $table->dropConstrainedForeignId('uploaded_by_id');
        });
    }
};
