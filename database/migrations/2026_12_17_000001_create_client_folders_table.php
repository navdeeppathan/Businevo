<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('client_folders', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tenant_id')->constrained('tenants')->cascadeOnDelete();
            $table->foreignId('client_id')->constrained('clients')->cascadeOnDelete();
            $table->foreignId('parent_id')->nullable()->constrained('client_folders')->cascadeOnDelete();
            $table->string('name', 120);
            $table->boolean('shared_with_client')->default(false);
            $table->boolean('is_restricted')->default(false);
            $table->unsignedSmallInteger('sort_order')->default(0);
            $table->timestamps();

            $table->index(['client_id', 'parent_id']);
        });

        Schema::table('portal_documents', function (Blueprint $table) {
            $table->foreignId('folder_id')->nullable()->after('client_id')->constrained('client_folders')->nullOnDelete();
        });

        Schema::table('clients', function (Blueprint $table) {
            $table->boolean('files_restricted')->default(false)->after('portal_enabled');
        });
    }

    public function down(): void
    {
        Schema::table('clients', function (Blueprint $table) {
            $table->dropColumn('files_restricted');
        });

        Schema::table('portal_documents', function (Blueprint $table) {
            $table->dropConstrainedForeignId('folder_id');
        });

        Schema::dropIfExists('client_folders');
    }
};
