<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Data\DueDateData;
use CsarCrr\InvoicingIntegration\Enums\Provider;
use CsarCrr\InvoicingIntegration\Facades\DueDate;

beforeEach(function () {
    mockConfiguration(Provider::MOLONI);
});

it('transforms due date data to provider payload', function () {
    expect(DueDate::create(DueDateData::make(['name' => '30 dias', 'days' => 30]))->getPayload()->toArray())
        ->toMatchArray(fixtures()->request()->dueDate()->files('create'));
});

it('sends the associated discount from the additional data', function () {
    $payload = DueDate::create(DueDateData::make(['name' => '30 dias', 'days' => 30])->additional(['associated_discount' => 5]))->getPayload();

    expect($payload->get('associated_discount'))->toBe(5);
});
