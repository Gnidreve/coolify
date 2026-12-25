<?php

use App\Models\InstanceSettings;
use App\Models\Team;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

uses(RefreshDatabase::class);

beforeEach(function () {
    InstanceSettings::forceCreate(['id' => 0, 'is_api_enabled' => true]);

    $this->team = Team::factory()->create();
    $this->user = User::factory()->create();
    $this->team->members()->attach($this->user->id, ['role' => 'owner']);
    session(['currentTeam' => $this->team]);
});

it('returns the token of the request without its secret', function () {
    $this->user->createToken('other', ['root']);
    $token = $this->user->createToken('phone', ['read', 'deploy'], now()->addDays(30)->startOfSecond());

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/token')
        ->assertOk()
        ->assertExactJson([
            'name' => 'phone',
            'team_id' => $this->team->id,
            'abilities' => ['read', 'deploy'],
            'scopes' => null,
            'expires_at' => $token->accessToken->expires_at->toJSON(),
        ]);
});

it('works with every permission', function (string $ability) {
    $token = $this->user->createToken('phone', [$ability])->plainTextToken;

    $this->withToken($token)
        ->getJson('/api/v1/token')
        ->assertOk()
        ->assertJsonPath('abilities', [$ability]);
})->with(['read', 'read:sensitive', 'write', 'write:sensitive', 'deploy', 'delete', 'root']);

it('returns the scopes of a limited token', function () {
    $scopes = [['scope' => 'project', 'uuid' => 'shop']];
    $token = $this->user->createToken('phone', ['read']);
    $token->accessToken->forceFill(['scopes' => $scopes])->save();

    $this->withToken($token->plainTextToken)
        ->getJson('/api/v1/token')
        ->assertOk()
        ->assertJsonPath('scopes', $scopes);
});

it('refuses a request without a valid token', function () {
    $this->getJson('/api/v1/token')->assertUnauthorized();
    $this->withToken('1|invalid')->getJson('/api/v1/token')->assertUnauthorized();
});

it('refuses a paused token and one whose owner left the team', function () {
    $token = $this->user->createToken('phone', ['read']);
    $token->accessToken->forceFill(['paused_at' => now()])->save();
    $this->withToken($token->plainTextToken)->getJson('/api/v1/token')->assertUnauthorized();

    $token->accessToken->forceFill(['paused_at' => null])->save();
    $this->team->members()->detach($this->user->id);
    $this->app['auth']->forgetGuards();
    $this->withToken($token->plainTextToken)->getJson('/api/v1/token')->assertUnauthorized();
});

it('is refused while the API is disabled', function () {
    InstanceSettings::query()->whereKey(0)->update(['is_api_enabled' => false]);
    $token = $this->user->createToken('phone', ['read'])->plainTextToken;

    $this->withToken($token)->getJson('/api/v1/token')->assertForbidden();
});
