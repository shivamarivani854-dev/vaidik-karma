<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        // One account per phone number. A Pandit is a user who also has a row in `pandits`.
        Schema::create('users', function (Blueprint $t) {
            $t->id();
            $t->ulid('public_id')->unique();
            $t->string('phone', 20)->unique();
            $t->string('name')->nullable();
            $t->string('preferred_language', 5)->default('hi');
            $t->string('status', 20)->default('active');
            $t->unsignedInteger('cod_refusals')->default(0);
            $t->timestamp('deletion_requested_at')->nullable();
            $t->timestamps();
        });

        // Staff and riders. Kept apart from app users, with their own login guard.
        Schema::create('admins', function (Blueprint $t) {
            $t->id();
            $t->string('name');
            $t->string('email')->unique();
            $t->string('phone', 20)->nullable();
            $t->string('password');
            $t->string('status', 20)->default('active');
            $t->text('app_authentication_secret')->nullable();
            $t->text('app_authentication_recovery_codes')->nullable();
            $t->rememberToken();
            $t->timestamps();
        });

        Schema::create('sessions', function (Blueprint $t) {
            $t->string('id')->primary();
            $t->foreignId('user_id')->nullable()->index();
            $t->string('ip_address', 45)->nullable();
            $t->text('user_agent')->nullable();
            $t->longText('payload');
            $t->integer('last_activity')->index();
        });

        Schema::create('otp_requests', function (Blueprint $t) {
            $t->id();
            $t->string('phone', 20)->index();
            $t->string('channel', 20)->default('whatsapp');
            $t->string('code_hash');
            $t->unsignedTinyInteger('attempts')->default(0);
            $t->timestamp('expires_at');
            $t->timestamp('used_at')->nullable();
            $t->string('ip', 45)->nullable();
            $t->string('device_id')->nullable();
            $t->timestamps();
        });

        Schema::create('user_devices', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('device_id');
            $t->string('platform', 20)->nullable();
            $t->string('push_token')->nullable();
            $t->string('app_version', 20)->nullable();
            $t->timestamp('last_seen_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'device_id']);
        });

        Schema::create('consents', function (Blueprint $t) {
            $t->id();
            $t->foreignId('user_id')->constrained()->cascadeOnDelete();
            $t->string('purpose', 40);
            $t->string('version', 20)->default('2026-12');
            $t->timestamp('granted_at')->nullable();
            $t->timestamp('withdrawn_at')->nullable();
            $t->timestamps();
            $t->unique(['user_id', 'purpose']);
        });

        Schema::create('settings', function (Blueprint $t) {
            $t->string('key')->primary();
            $t->json('value')->nullable();
            $t->timestamps();
        });

        // Every change to a business rule adds a row. Orders keep the row they were priced with.
        Schema::create('rule_versions', function (Blueprint $t) {
            $t->id();
            $t->json('rules');
            $t->foreignId('created_by')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('reason')->nullable();
            $t->timestamps();
        });

        Schema::create('audit_logs', function (Blueprint $t) {
            $t->id();
            $t->foreignId('admin_id')->nullable()->constrained('admins')->nullOnDelete();
            $t->string('action', 60);
            $t->string('subject_type')->nullable();
            $t->unsignedBigInteger('subject_id')->nullable();
            $t->json('before')->nullable();
            $t->json('after')->nullable();
            $t->string('reason')->nullable();
            $t->timestamps();
            $t->index(['subject_type', 'subject_id']);
        });
    }

    public function down(): void
    {
        foreach (['audit_logs', 'rule_versions', 'settings', 'consents', 'user_devices', 'otp_requests', 'sessions', 'admins', 'users'] as $x) {
            Schema::dropIfExists($x);
        }
    }
};
