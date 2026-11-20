<?php

use Certles\FilamentMaps\Tests\TestCase;

uses(TestCase::class)->in('Feature', 'Unit');

function photonFixture(string $name): array
{
    return json_decode(file_get_contents(__DIR__ . "/Fixtures/photon/{$name}.json"), true);
}
