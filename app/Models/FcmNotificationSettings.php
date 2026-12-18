<?php

namespace App\Models;

use App\Traits\TracksDeliveryFailures;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Notifications\Notifiable;

class FcmNotificationSettings extends Model
{
    use Notifiable, TracksDeliveryFailures;

    public $timestamps = false;

    public const WRITE_ONLY_ATTRIBUTES = [
        'fcm_service_account',
    ];

    protected $fillable = [
        'team_id',

        'fcm_enabled',
        'fcm_service_account',
        'fcm_target_type',
        'fcm_target',

        'deployment_success_fcm_notifications',
        'deployment_failure_fcm_notifications',
        'status_change_fcm_notifications',
        'restart_limit_reached_fcm_notifications',
        'backup_success_fcm_notifications',
        'backup_failure_fcm_notifications',
        'scheduled_task_success_fcm_notifications',
        'scheduled_task_failure_fcm_notifications',
        'docker_cleanup_success_fcm_notifications',
        'docker_cleanup_failure_fcm_notifications',
        'server_disk_usage_fcm_notifications',
        'server_reachable_fcm_notifications',
        'server_unreachable_fcm_notifications',
        'server_patch_fcm_notifications',
        'server_auto_update_fcm_notifications',
        'traefik_outdated_fcm_notifications',
        'image_vulnerabilities_fcm_notifications',
    ];

    protected $hidden = [
        'fcm_service_account',
        'fcm_target',
    ];

    protected $casts = [
        'fcm_enabled' => 'boolean',
        'fcm_service_account' => 'encrypted',
        'fcm_target' => 'encrypted',

        'deployment_success_fcm_notifications' => 'boolean',
        'deployment_failure_fcm_notifications' => 'boolean',
        'status_change_fcm_notifications' => 'boolean',
        'restart_limit_reached_fcm_notifications' => 'boolean',
        'backup_success_fcm_notifications' => 'boolean',
        'backup_failure_fcm_notifications' => 'boolean',
        'scheduled_task_success_fcm_notifications' => 'boolean',
        'scheduled_task_failure_fcm_notifications' => 'boolean',
        'docker_cleanup_success_fcm_notifications' => 'boolean',
        'docker_cleanup_failure_fcm_notifications' => 'boolean',
        'server_disk_usage_fcm_notifications' => 'boolean',
        'server_reachable_fcm_notifications' => 'boolean',
        'server_unreachable_fcm_notifications' => 'boolean',
        'server_patch_fcm_notifications' => 'boolean',
        'server_auto_update_fcm_notifications' => 'boolean',
        'traefik_outdated_fcm_notifications' => 'boolean',
        'image_vulnerabilities_fcm_notifications' => 'boolean',
    ];

    public function team()
    {
        return $this->belongsTo(Team::class);
    }

    public function isEnabled()
    {
        return $this->fcm_enabled;
    }

    public function notificationChannelName(): string
    {
        return 'Firebase Cloud Messaging';
    }

    protected function disableNotificationChannel(): void
    {
        $this->fcm_enabled = false;
    }
}
