<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use App\Models\User;
use Laravel\Passport\Client;
use Laravel\Passport\RefreshToken;
use Laravel\Passport\Token;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('api-key:create {user : Admin user ID} {name : Key name}', function () {
    $user = User::find($this->argument('user'));
    if (! $user || $user->role !== 'Admin') {
        $this->error('An existing Admin user is required.');

        return 1;
    }

    $result = $user->createToken($this->argument('name'));
    $this->line('Token ID: '.$result->token->id);
    $this->line('API key (shown once): '.$result->accessToken);

    return 0;
})->purpose('Create a 90-day API key for an administrator');

Artisan::command('api-key:revoke {token : Token ID}', function () {
    $token = Token::with('client')->find($this->argument('token'));
    if (! $token || ! $token->client || ! $token->client->hasGrantType('personal_access')) {
        $this->error('API key not found.');

        return 1;
    }

    $token->revoke();
    $this->info('API key revoked.');

    return 0;
})->purpose('Revoke an API key by token ID');

Artisan::command('oauth-client:revoke {client : OAuth client ID}', function () {
    $client = Client::find($this->argument('client'));
    if (! $client || ! $client->hasGrantType('authorization_code')) {
        $this->error('OAuth authorization-code client not found.');

        return 1;
    }

    $client->getConnection()->transaction(function () use ($client) {
        $client->forceFill(['revoked' => true])->save();
        $client->authCodes()->update(['revoked' => true]);
        RefreshToken::whereIn('access_token_id', $client->tokens()->select('id'))
            ->update(['revoked' => true]);
        $client->tokens()->update(['revoked' => true]);
    });
    $this->info('OAuth client revoked.');

    return 0;
})->purpose('Revoke an OAuth client and disable its access and refresh tokens');
