<?php

namespace App\Livewire\Notifications;

use App\Livewire\Notifications\Concerns\ThrottlesTestNotifications;
use App\Livewire\Notifications\Concerns\TogglesNotificationEvents;
use App\Models\FcmNotificationSettings;
use App\Models\Team;
use App\Notifications\Test;
use App\Rules\ValidFcmServiceAccount;
use Illuminate\Foundation\Auth\Access\AuthorizesRequests;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Locked;
use Livewire\Attributes\Validate;
use Livewire\Component;

class Fcm extends Component
{
    use AuthorizesRequests, ThrottlesTestNotifications, TogglesNotificationEvents;

    protected $listeners = ['refresh' => '$refresh'];

    #[Locked]
    public Team $team;

    #[Locked]
    public FcmNotificationSettings $settings;

    #[Locked]
    public ?string $configuredServiceAccount = null;

    #[Validate(['boolean'])]
    public bool $fcmEnabled = false;

    #[Validate(['nullable', 'string', new ValidFcmServiceAccount])]
    public ?string $fcmServiceAccount = null;

    #[Validate(['required', 'in:topic,token'])]
    public string $fcmTargetType = 'topic';

    #[Validate(['required_if:fcmEnabled,true', 'nullable', 'string', 'max:4096', 'regex:/^[A-Za-z0-9\-_.~%:]+$/'])]
    public ?string $fcmTarget = null;

    #[Validate(['boolean'])]
    public bool $deploymentSuccessFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $deploymentFailureFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $statusChangeFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $restartLimitReachedFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $backupSuccessFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $backupFailureFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $scheduledTaskSuccessFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $scheduledTaskFailureFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $dockerCleanupSuccessFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $dockerCleanupFailureFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $serverDiskUsageFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $serverReachableFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $serverUnreachableFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $serverPatchFcmNotifications = false;

    #[Validate(['boolean'])]
    public bool $serverAutoUpdateFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $traefikOutdatedFcmNotifications = true;

    #[Validate(['boolean'])]
    public bool $imageVulnerabilitiesFcmNotifications = false;

    public function mount()
    {
        try {
            $this->team = auth()->user()->currentTeam();
            $this->settings = $this->team->fcmNotificationSettings;
            $this->authorize('view', $this->settings);
            $this->syncData();
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    private function syncData(bool $toModel = false): void
    {
        if ($toModel) {
            $this->validate();
            if ($this->fcmEnabled && blank($this->fcmServiceAccount) && blank($this->settings->fcm_service_account)) {
                throw ValidationException::withMessages(['fcmServiceAccount' => 'The service account key is required.']);
            }
            $this->settings->fcm_enabled = $this->fcmEnabled;
            if (filled($this->fcmServiceAccount)) {
                $this->settings->fcm_service_account = $this->fcmServiceAccount;
            }
            $this->settings->fcm_target_type = $this->fcmTargetType;
            $this->settings->fcm_target = $this->fcmTarget;

            $this->settings->deployment_success_fcm_notifications = $this->deploymentSuccessFcmNotifications;
            $this->settings->deployment_failure_fcm_notifications = $this->deploymentFailureFcmNotifications;
            $this->settings->status_change_fcm_notifications = $this->statusChangeFcmNotifications;
            $this->settings->restart_limit_reached_fcm_notifications = $this->restartLimitReachedFcmNotifications;
            $this->settings->backup_success_fcm_notifications = $this->backupSuccessFcmNotifications;
            $this->settings->backup_failure_fcm_notifications = $this->backupFailureFcmNotifications;
            $this->settings->scheduled_task_success_fcm_notifications = $this->scheduledTaskSuccessFcmNotifications;
            $this->settings->scheduled_task_failure_fcm_notifications = $this->scheduledTaskFailureFcmNotifications;
            $this->settings->docker_cleanup_success_fcm_notifications = $this->dockerCleanupSuccessFcmNotifications;
            $this->settings->docker_cleanup_failure_fcm_notifications = $this->dockerCleanupFailureFcmNotifications;
            $this->settings->server_disk_usage_fcm_notifications = $this->serverDiskUsageFcmNotifications;
            $this->settings->server_reachable_fcm_notifications = $this->serverReachableFcmNotifications;
            $this->settings->server_unreachable_fcm_notifications = $this->serverUnreachableFcmNotifications;
            $this->settings->server_patch_fcm_notifications = $this->serverPatchFcmNotifications;
            $this->settings->server_auto_update_fcm_notifications = $this->serverAutoUpdateFcmNotifications;
            $this->settings->traefik_outdated_fcm_notifications = $this->traefikOutdatedFcmNotifications;
            $this->settings->image_vulnerabilities_fcm_notifications = $this->imageVulnerabilitiesFcmNotifications;

            $changedFields = array_keys($this->settings->getDirty());
            $this->settings->save();
            $this->auditNotificationSettings($changedFields);
            $this->fcmServiceAccount = null;
            $this->configuredServiceAccount = $this->describeServiceAccount();
            refreshSession();
        } else {
            $this->fcmEnabled = $this->settings->fcm_enabled;
            $this->fcmTargetType = $this->settings->fcm_target_type ?? 'topic';
            $this->fcmServiceAccount = null;
            if (auth()->user()->can('update', $this->settings)) {
                $this->fcmTarget = $this->settings->fcm_target;
                $this->configuredServiceAccount = $this->describeServiceAccount();
            } else {
                $this->fcmTarget = null;
                $this->configuredServiceAccount = null;
            }

            $this->deploymentSuccessFcmNotifications = $this->settings->deployment_success_fcm_notifications;
            $this->deploymentFailureFcmNotifications = $this->settings->deployment_failure_fcm_notifications;
            $this->statusChangeFcmNotifications = $this->settings->status_change_fcm_notifications;
            $this->restartLimitReachedFcmNotifications = $this->settings->restart_limit_reached_fcm_notifications;
            $this->backupSuccessFcmNotifications = $this->settings->backup_success_fcm_notifications;
            $this->backupFailureFcmNotifications = $this->settings->backup_failure_fcm_notifications;
            $this->scheduledTaskSuccessFcmNotifications = $this->settings->scheduled_task_success_fcm_notifications;
            $this->scheduledTaskFailureFcmNotifications = $this->settings->scheduled_task_failure_fcm_notifications;
            $this->dockerCleanupSuccessFcmNotifications = $this->settings->docker_cleanup_success_fcm_notifications;
            $this->dockerCleanupFailureFcmNotifications = $this->settings->docker_cleanup_failure_fcm_notifications;
            $this->serverDiskUsageFcmNotifications = $this->settings->server_disk_usage_fcm_notifications;
            $this->serverReachableFcmNotifications = $this->settings->server_reachable_fcm_notifications;
            $this->serverUnreachableFcmNotifications = $this->settings->server_unreachable_fcm_notifications;
            $this->serverPatchFcmNotifications = $this->settings->server_patch_fcm_notifications;
            $this->serverAutoUpdateFcmNotifications = $this->settings->server_auto_update_fcm_notifications;
            $this->traefikOutdatedFcmNotifications = $this->settings->traefik_outdated_fcm_notifications;
            $this->imageVulnerabilitiesFcmNotifications = $this->settings->image_vulnerabilities_fcm_notifications;
        }
    }

    private function describeServiceAccount(): ?string
    {
        $account = json_decode((string) $this->settings->fcm_service_account, true);
        if (! is_array($account) || ! is_string($account['client_email'] ?? null)) {
            return null;
        }

        return is_string($account['project_id'] ?? null)
            ? "{$account['client_email']} ({$account['project_id']})"
            : $account['client_email'];
    }

    private function validateCanEnable(): void
    {
        $this->validate([
            'fcmTarget' => 'required',
        ], [
            'fcmTarget.required' => 'Target is required.',
        ]);
    }

    public function instantSaveFcmEnabled()
    {
        try {
            $this->validateCanEnable();
            $this->saveModel();
        } catch (\Throwable $e) {
            $this->fcmEnabled = (bool) $this->settings->refresh()->fcm_enabled;

            return handleError($e, $this);
        } finally {
            $this->dispatch('refresh');
        }
    }

    public function toggleFcmEnabled()
    {
        try {
            $this->resetErrorBag();

            if ($this->fcmEnabled) {
                $this->fcmEnabled = false;
            } else {
                $this->validateCanEnable();
                $this->fcmEnabled = true;
            }

            $this->saveModel();
        } catch (\Throwable $e) {
            $this->syncData();

            return handleError($e, $this);
        } finally {
            $this->dispatch('refresh');
        }
    }

    public function instantSave()
    {
        try {
            $this->authorize('update', $this->settings);
            $this->syncData(true);
        } catch (\Throwable $e) {
            return handleError($e, $this);
        } finally {
            $this->dispatch('refresh');
        }
    }

    public function submit()
    {
        try {
            $this->resetErrorBag();
            $this->authorize('update', $this->settings);
            $this->syncData(true);
            $this->saveModel();
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function saveModel()
    {
        $this->authorize('update', $this->settings);

        $this->syncData(true);
        refreshSession();
        $this->dispatch('success', 'Settings saved.');
    }

    public function removeServiceAccount()
    {
        try {
            $this->authorize('update', $this->settings);
            $this->settings->update(['fcm_service_account' => null, 'fcm_enabled' => false]);
            $this->auditNotificationSettings(['fcm_service_account', 'fcm_enabled']);
            $this->fcmEnabled = false;
            $this->fcmServiceAccount = null;
            $this->configuredServiceAccount = null;
            $this->dispatch('success', 'Service account key removed.');
        } catch (\Throwable $e) {
            return handleError($e, $this);
        } finally {
            $this->dispatch('refresh');
        }
    }

    public function sendTestNotification()
    {
        try {
            $this->authorize('sendTest', $this->settings);
            $this->throttleTestNotification('fcm', function () {
                $this->team->notify(new Test(channel: 'fcm'));
                $this->dispatch('success', 'Test notification sent.');
            });
        } catch (\Throwable $e) {
            return handleError($e, $this);
        }
    }

    public function render()
    {
        return view('livewire.notifications.fcm');
    }

    private function auditNotificationSettings(array $changedFields): void
    {
        if ($changedFields !== []) {
            auditLog('ui.notifications.fcm.updated', ['team_id' => $this->team->id, 'changed_fields' => $changedFields]);
        }
    }
}
