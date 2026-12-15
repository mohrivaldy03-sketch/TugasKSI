<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // The old unique index prevents the email column from being converted to text.
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_unique');
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email_hash', 64)->nullable()->after('email');
            $table->string('phone_hash', 64)->nullable()->after('phone');

            $table->text('email')->change();
            $table->text('phone')->nullable()->change();
            $table->text('active_session_ip')->nullable()->change();
            $table->text('active_session_user_agent')->nullable()->change();
            $table->text('terms_accepted_ip')->nullable()->change();

            $table->unique('email_hash');
            $table->index('phone_hash');
        });

        // Encrypted values are longer than the original varchar columns.
        Schema::table('audit_unmask_logs', function (Blueprint $table) {
            $table->text('ip_address')->change();
        });

        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->text('ip_address')->nullable()->change();
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique('users_email_hash_unique');
            $table->dropIndex('users_phone_hash_index');
            $table->dropColumn(['email_hash', 'phone_hash']);
        });

        Schema::table('users', function (Blueprint $table) {
            $table->string('email', 255)->change();
            $table->string('phone', 30)->nullable()->change();
            $table->string('active_session_ip', 45)->nullable()->change();
            $table->string('active_session_user_agent', 255)->nullable()->change();
            $table->string('terms_accepted_ip', 45)->nullable()->change();

            $table->unique('email');
        });

        Schema::table('audit_unmask_logs', function (Blueprint $table) {
            $table->string('ip_address', 45)->change();
        });

        Schema::table('terms_acceptances', function (Blueprint $table) {
            $table->string('ip_address', 45)->nullable()->change();
        });
    }
};
