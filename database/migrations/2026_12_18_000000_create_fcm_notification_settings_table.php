<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('fcm_notification_settings')) {
            Schema::create('fcm_notification_settings', function (Blueprint $table) {
                $table->id();
                $table->foreignId('team_id')->constrained()->cascadeOnDelete();

                $table->boolean('fcm_enabled')->default(false);
                $table->text('fcm_service_account')->nullable();
                $table->string('fcm_target_type')->default('topic');
                $table->text('fcm_target')->nullable();

                $table->boolean('deployment_success_fcm_notifications')->default(false);
                $table->boolean('deployment_failure_fcm_notifications')->default(true);
                $table->boolean('status_change_fcm_notifications')->default(false);
                $table->boolean('restart_limit_reached_fcm_notifications')->default(true);
                $table->boolean('backup_success_fcm_notifications')->default(false);
                $table->boolean('backup_failure_fcm_notifications')->default(true);
                $table->boolean('scheduled_task_success_fcm_notifications')->default(false);
                $table->boolean('scheduled_task_failure_fcm_notifications')->default(true);
                $table->boolean('docker_cleanup_success_fcm_notifications')->default(false);
                $table->boolean('docker_cleanup_failure_fcm_notifications')->default(true);
                $table->boolean('server_disk_usage_fcm_notifications')->default(true);
                $table->boolean('server_reachable_fcm_notifications')->default(false);
                $table->boolean('server_unreachable_fcm_notifications')->default(true);
                $table->boolean('server_patch_fcm_notifications')->default(false);
                $table->boolean('server_auto_update_fcm_notifications')->default(true);
                $table->boolean('traefik_outdated_fcm_notifications')->default(true);
                $table->boolean('image_vulnerabilities_fcm_notifications')->default(false);
                $table->integer('failure_count')->default(0);

                $table->unique(['team_id']);
            });
        }

        DB::table('teams')->select('id')->chunkById(100, function ($teams) {
            foreach ($teams as $team) {
                try {
                    DB::table('fcm_notification_settings')->insertOrIgnore(['team_id' => $team->id]);
                } catch (Throwable $e) {
                    Log::error('Error creating fcm notification settings for existing teams: '.$e->getMessage());
                }
            }
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('fcm_notification_settings');
    }
};
