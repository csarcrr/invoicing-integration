<?php

declare(strict_types=1);

use CsarCrr\InvoicingIntegration\Facades\Salesman;
use Illuminate\Support\Facades\Http;

test('maps each listed salesman and keeps the additional data', function () {
    Http::fake(mockResponse(fixtures()->response()->salesman()->files('find')));

    $salesmen = Salesman::find()->execute()->get();

    expect($salesmen)->toHaveCount(2)
        ->and($salesmen->first()->id)->toBe(10)
        ->and($salesmen->first()->name)->toBe('Ana Silva')
        ->and($salesmen->first()->getAdditionalData())->not->toBeEmpty();
})->with('providers');
