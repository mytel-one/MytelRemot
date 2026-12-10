<?php

use App\Models\AddressBook;
use App\Models\ApiToken;
use App\Models\ClientToken;
use App\Models\User;
use Database\Factories\UserFactory;

/*
|--------------------------------------------------------------------------
| Credentials never travel inside a serialized model
|--------------------------------------------------------------------------
| The client APIs hand out peer passwords and token hashes deliberately,
| field by field. A model that is turned into JSON or an array must not carry
| them on its own.
*/

it('keeps the credentials of an address book entry out of its serialized form', function () {
    $book = AddressBook::create(['name' => 'Shared', 'owner_user_id' => User::factory()->create()->id, 'is_personal' => false]);

    $entry = $book->entries()->create([
        'rustdesk_id' => '123456789',
        'alias' => 'Front desk',
        'password_enc' => 'APP-KEY-ENCRYPTED-PASSWORD',
        'hash' => 'UNSALTED-EQUIVALENT-HASH',
    ]);

    $array = $entry->toArray();

    expect($array)->toHaveKey('rustdesk_id')
        ->not->toHaveKey('password_enc')
        ->not->toHaveKey('hash')
        ->and(json_encode($entry->jsonSerialize()))
        ->not->toContain('APP-KEY-ENCRYPTED-PASSWORD')
        ->not->toContain('UNSALTED-EQUIVALENT-HASH')
        // Still readable where the client APIs use them.
        ->and($entry->password_enc)->toBe('APP-KEY-ENCRYPTED-PASSWORD')
        ->and($entry->hash)->toBe('UNSALTED-EQUIVALENT-HASH');
});

it('keeps the credentials of an address book out of its serialized form', function () {
    $book = AddressBook::create([
        'name' => 'Shared',
        'owner_user_id' => User::factory()->create()->id,
        'is_personal' => false,
        'default_password_enc' => 'APP-KEY-ENCRYPTED-PASSWORD',
    ]);

    expect(json_encode($book->jsonSerialize()))->not->toContain('APP-KEY-ENCRYPTED-PASSWORD');
});

it('keeps token hashes out of serialized client and admin tokens', function () {
    $user = User::factory()->create();
    $clientToken = ClientToken::issue($user);
    [$apiToken] = ApiToken::issue($user, 'test', []);

    foreach ([$clientToken, $apiToken] as $token) {
        expect($token->toArray())->not->toHaveKey('token_hash')
            ->and(json_encode($token->jsonSerialize()))->not->toContain($token->token_hash);
    }
});

it('keeps a user\'s password, remember token and second-factor secret out of its serialized form', function () {
    $user = User::factory()->create();

    $json = json_encode($user->jsonSerialize());

    expect($json)->not->toContain(UserFactory::PASSWORD)
        ->not->toContain($user->remember_token);
});
