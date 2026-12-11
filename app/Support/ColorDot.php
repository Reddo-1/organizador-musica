<?php

namespace App\Support;

use App\Enums\RekordboxColor;
use Illuminate\Support\HtmlString;

/** The track colour of rekordbox as a small dot named for screen readers; nothing without a colour. */
final class ColorDot
{
    public static function render(?RekordboxColor $color): HtmlString
    {
        if ($color === null) {
            return new HtmlString('');
        }

        return new HtmlString(sprintf(
            '<span class="app-dot fi-color fi-color-%s" role="img" aria-label="Color %s" title="Color %s"></span>',
            e(Palette::rekordbox($color)),
            e(mb_strtolower($color->label())),
            e(mb_strtolower($color->label())),
        ));
    }
}
