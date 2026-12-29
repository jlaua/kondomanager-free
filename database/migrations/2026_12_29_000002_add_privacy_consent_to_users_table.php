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
            if (! Schema::hasColumn('users', 'privacy_accepted_at')) {
                $table->timestamp('privacy_accepted_at')->nullable()->after('is_read_only_demo');
            }
            if (! Schema::hasColumn('users', 'privacy_version')) {
                $table->string('privacy_version', 32)->nullable()->after('privacy_accepted_at');
            }
            if (! Schema::hasColumn('users', 'privacy_accepted_ip')) {
                $table->string('privacy_accepted_ip', 45)->nullable()->after('privacy_version');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $cols = array_filter(
                ['privacy_accepted_at', 'privacy_version', 'privacy_accepted_ip'],
                fn (string $c) => Schema::hasColumn('users', $c)
            );
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
