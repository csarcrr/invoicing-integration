<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\UserData;

it('defaults every user field to null', function () {
    $user = UserData::make([]);

    expect($user->id)->toBeNull()
        ->and($user->name)->toBeNull()
        ->and($user->email)->toBeNull();
});
