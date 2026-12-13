<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * One table for user and system subscribers; PostgreSQL enforces the rules (ADR 0002).
 */
return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('subscriptions', function (Blueprint $table) {
            $table->id();
            $table->foreignId('system_id')->constrained()->cascadeOnDelete();
            $table->foreignId('subscriber_user_id')->nullable()->constrained('users')->cascadeOnDelete();
            $table->foreignId('subscriber_system_id')->nullable()->constrained('systems')->cascadeOnDelete();
            $table->timestamps();
        });

        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_one_subscriber CHECK (num_nonnulls(subscriber_user_id, subscriber_system_id) = 1)');
        DB::statement('ALTER TABLE subscriptions ADD CONSTRAINT subscriptions_no_self CHECK (subscriber_system_id IS DISTINCT FROM system_id)');
        DB::statement('CREATE UNIQUE INDEX subscriptions_user_unique ON subscriptions (system_id, subscriber_user_id) WHERE subscriber_user_id IS NOT NULL');
        DB::statement('CREATE UNIQUE INDEX subscriptions_system_unique ON subscriptions (system_id, subscriber_system_id) WHERE subscriber_system_id IS NOT NULL');
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('subscriptions');
    }
};
