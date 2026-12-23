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

namespace CanyonGBS\Common\Enums;

use Filament\Support\Colors\Color as ColorHelper;
use Filament\Support\Contracts\HasLabel;
use Filament\Support\Facades\FilamentColor;
use Illuminate\Support\Str;

enum Color: string implements HasLabel
{
    case Black = 'black';

    case LightGray = 'light-gray';

    case Gray = 'gray';

    case DarkGray = 'dark-gray';

    case Red = 'red';

    case Orange = 'orange';

    case Amber = 'amber';

    case Yellow = 'yellow';

    case Lime = 'lime';

    case Green = 'green';

    case ForestGreen = 'forest-green';

    case Emerald = 'emerald';

    case Teal = 'teal';

    case Cyan = 'cyan';

    case Sky = 'sky';

    case Blue = 'blue';

    case Navy = 'navy';

    case Indigo = 'indigo';

    case Violet = 'violet';

    case Purple = 'purple';

    case Fuchsia = 'fuchsia';

    case Pink = 'pink';

    case Rose = 'rose';

    public function getLabel(): string
    {
        return Str::headline($this->name);
    }

    public function isShade(): bool
    {
        return match ($this) {
            self::Black, self::LightGray, self::DarkGray, self::Navy, self::ForestGreen => true,
            default => false,
        };
    }

    public function getRgb(): string
    {
        return match ($this) {
            self::Black => 'rgb(0, 0, 0)',
            self::LightGray => ColorHelper::convertToRgb(FilamentColor::getColors()[self::Gray->value][300]),
            self::DarkGray => ColorHelper::convertToRgb(FilamentColor::getColors()[self::Gray->value][700]),
            self::Navy => 'rgb(0, 0, 128)',
            self::ForestGreen => 'rgb(1, 68, 33)',
            default => ColorHelper::convertToRgb(FilamentColor::getColors()[$this->value][500]),
        };
    }
}
