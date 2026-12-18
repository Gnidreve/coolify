<div>
    <x-slot:title>
        Firebase Cloud Messaging Notifications | Coolify
    </x-slot>

    <x-notification.settings-layout>
    <div class="application-settings-form flex flex-col gap-6">
        <form wire:submit="submit">
            <x-unsaved-bar action="submit" />
            <x-application.settings-section title="Firebase Cloud Messaging"
                description="Deliver team alerts as push notifications to the apps of your Firebase project.">
                <x-slot:actions>
                    <x-notification.channel-actions :enabled="$fcmEnabled" enabledProperty="fcmEnabled"
                        toggleMethod="instantSaveFcmEnabled" :canUpdate="auth()->user()->can('update', $settings)"
                        :canResource="$settings" />
                </x-slot:actions>

                <div class="grid gap-4 lg:grid-cols-2">
                    @can('update', $settings)
                        <div class="flex flex-col gap-2 lg:col-span-2">
                            @if ($configuredServiceAccount)
                                <div class="flex items-end gap-2">
                                    <x-forms.input disabled label="Service account" :value="$configuredServiceAccount"
                                        helper="The key is stored encrypted and is never shown again. Paste a new key file below to replace it." />
                                    <x-modal-confirmation title="Remove the service account key?" buttonTitle="Remove key"
                                        submitAction="removeServiceAccount" canGate="update" :canResource="$settings"
                                        :actions="['The service account key is deleted from Coolify.', 'Firebase Cloud Messaging notifications turn off.']"
                                        :confirmWithText="false" :confirmWithPassword="false" step2ButtonText="Remove key" />
                                </div>
                            @endif
                            <x-forms.textarea id="fcmServiceAccount" rows="4" autocomplete="off" spellcheck="false"
                                :label="$configuredServiceAccount ? 'New service account key' : 'Service account key'"
                                :required="$fcmEnabled && ! $configuredServiceAccount"
                                placeholder='{"type": "service_account", "project_id": "...", ...}'
                                helper="The JSON key file of a service account in your Firebase project (Project settings → Service accounts → Generate new private key). The service account needs permission to send messages." />
                        </div>
                        <x-forms.listbox id="fcmTargetType" label="Send to" live :options="[
                            ['value' => 'topic', 'label' => 'Topic'],
                            ['value' => 'token', 'label' => 'Device token'],
                        ]" />
                        <x-forms.input type="password" autocomplete="new-password" :required="$fcmEnabled" id="fcmTarget"
                            :label="$fcmTargetType === 'token' ? 'Device token' : 'Topic'"
                            :placeholder="$fcmTargetType === 'token' ? '' : 'coolify-alerts'"
                            :helper="$fcmTargetType === 'token'
                                ? 'The registration token of one app installation.'
                                : 'Every app installation that subscribed to this topic receives the alerts. Letters, numbers, and - _ . ~ %'" />
                    @else
                        <x-forms.input disabled label="Service account" value="Hidden (only admins can view)" />
                        <x-forms.input disabled label="Target" value="Hidden (only admins can view)" />
                    @endcan
                </div>
            </x-application.settings-section>
        </form>

        <x-notification.event-grid :settings="$settings" channel="fcm" />
    </div>
    </x-notification.settings-layout>
</div>
