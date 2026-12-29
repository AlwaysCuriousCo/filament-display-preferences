<?php

declare(strict_types=1);

namespace AlwaysCurious\FilamentDisplayPreferences;

use Illuminate\Database\Eloquent\Model;

/**
 * One choice one person made, such as the order of a dashboard's widgets or the settings of a widget.
 */
class DisplayPreference extends Model
{
    protected $fillable = ['user_type', 'user_id', 'key', 'value'];

    protected $casts = ['value' => 'json'];
}
