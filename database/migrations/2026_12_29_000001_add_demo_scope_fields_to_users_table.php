<?php
// SPDX-License-Identifier: AGPL-3.0-or-later
// Copyright (C) Vincenzo Vecchio — KondoManager, https://github.com/vince844/kondomanager-free
// Additional terms under AGPL-3.0 section 7(b) and 7(c) apply: see the NOTICE file.

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (! Schema::hasColumn('users', 'restricted_condominio_id')) {
                $table->foreignId('restricted_condominio_id')
                    ->nullable()
                    ->after('email_verified_at')
                    ->constrained('condomini')
                    ->nullOnDelete();
            }

            if (! Schema::hasColumn('users', 'is_read_only_demo')) {
                $table->boolean('is_read_only_demo')
                    ->default(false)
                    ->after('restricted_condominio_id');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            if (Schema::hasColumn('users', 'restricted_condominio_id')) {
                $table->dropConstrainedForeignId('restricted_condominio_id');
            }

            if (Schema::hasColumn('users', 'is_read_only_demo')) {
                $table->dropColumn('is_read_only_demo');
            }
        });
    }
};
