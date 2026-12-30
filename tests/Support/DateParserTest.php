<?php

/*
<COPYRIGHT>

    Copyright © 2016-2026, Canyon GBS LLC. All rights reserved.

    Canyon GBS Common is licensed under the Elastic License 2.0. For more details,
    see https://github.com/canyongbs/common/blob/main/LICENSE.

    Notice:

    - You may not provide the software to third parties as a hosted or managed
      service, where the service provides users with access to any substantial set of
      the features or functionality of the software.
    - You may not move, change, disable, or circumvent the license key functionality
      in the software, and you may not remove or obscure any functionality in the
      software that is protected by the license key.
    - You may not alter, remove, or obscure any licensing, copyright, or other notices
      of the licensor in the software. Any use of the licensor’s trademarks is subject
      to applicable law.
    - Canyon GBS LLC respects the intellectual property rights of others and expects the
      same in return. Canyon GBS™ and Canyon GBS Common are registered trademarks of
      Canyon GBS LLC, and we are committed to enforcing and protecting our trademarks
      vigorously.
    - The software solution, including services, infrastructure, and code, is offered as a
      Software as a Service (SaaS) by Canyon GBS LLC.
    - Use of this software implies agreement to the license terms and conditions as stated
      in the Elastic License 2.0.

    For more information or inquiries please visit our website at
    https://www.canyongbs.com or contact us via email at legal@canyongbs.com.

</COPYRIGHT>
*/

use CanyonGBS\Common\Support\DateParser;

it('parses a date string', function (string $value, string $expected): void {
    expect(DateParser::parse($value)?->toIso8601String())->toBe($expected);
})->with([
    'date' => ['2019-05-30', '2019-05-30T00:00:00+00:00'],
    'date time with an offset' => ['2024-01-15T10:30:00-05:00', '2024-01-15T10:30:00-05:00'],
]);

it('parses a date string in an exact format, zeroing the fields it does not have', function (): void {
    expect(DateParser::parse('08-26-2024', 'm-d-Y')?->toIso8601String())->toBe('2024-08-26T00:00:00+00:00');
});

it('reads a value without its own offset in the given timezone', function (?string $format, string $value, string $expected): void {
    expect(DateParser::parse($value, $format, 'America/Los_Angeles')?->toIso8601String())->toBe($expected);
})->with([
    'free form' => [null, '2024-01-15 10:30:00', '2024-01-15T10:30:00-08:00'],
    'exact format' => ['m-d-Y H:i', '01-15-2024 10:30', '2024-01-15T10:30:00-08:00'],
    'with its own offset' => [null, '2024-01-15T10:30:00-05:00', '2024-01-15T10:30:00-05:00'],
]);

it('returns null for a value that is not a parseable date', function (mixed $value, ?string $format): void {
    expect(DateParser::parse($value, $format))->toBeNull();
})->with([
    'null' => [null, null],
    'blank' => ['   ', null],
    'not a string' => [20190530, null],
    'not a date' => ['not a date', null],
    'wrong format' => ['2024-08-26', 'm-d-Y'],
    'null byte with a format' => ["2024-08-26\0", 'Y-m-d'],
]);
