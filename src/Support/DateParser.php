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

namespace CanyonGBS\Common\Support;

use Carbon\CarbonImmutable;
use Carbon\Exceptions\InvalidFormatException;

class DateParser
{
    /**
     * Parses an untrusted value, such as an API field, into a date, or `null` when it is not a string that can be parsed.
     *
     * @param  ?string  $format  An exact format the value must match; fields missing from it are zeroed rather than taken from now.
     * @param  ?string  $timezone  The timezone a value without its own offset is in; the app timezone when null.
     */
    public static function parse(mixed $value, ?string $format = null, ?string $timezone = null): ?CarbonImmutable
    {
        if (! is_string($value) || blank($value)) {
            return null;
        }

        if ($format !== null) {
            // PHP throws a ValueError, rather than failing to parse, when the value has a null byte.
            if (str_contains($value, "\0") || ! CarbonImmutable::canBeCreatedFromFormat($value, $format)) {
                return null;
            }

            return CarbonImmutable::createFromFormat("!{$format}", $value, $timezone) ?: null;
        }

        try {
            return CarbonImmutable::parse($value, $timezone);
        } catch (InvalidFormatException) {
            return null;
        }
    }
}
