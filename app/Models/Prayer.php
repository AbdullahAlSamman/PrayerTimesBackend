<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * One row per day. The data itself is loaded from an external SQL dump.
 *
 * @property int $id
 * @property string $sDate Gregorian date, matched verbatim by the API.
 * @property string $mDate Hijri date.
 * @property string $fajer
 * @property string $sunrise
 * @property string $duhr
 * @property string $asr
 * @property string $maghrib
 * @property string $isha
 */
class Prayer extends Model
{
    //
}
