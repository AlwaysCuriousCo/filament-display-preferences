<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('display_preferences', function (Blueprint $table): void {
            $table->id();
            $table->string('user_type');
            // A string, so it holds integer, UUID and ULID keys alike.
            $table->string('user_id', 64);
            $table->string('key');
            $table->json('value');
            $table->timestamps();

            $table->unique(['user_type', 'user_id', 'key']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('display_preferences');
    }
};
