<?php

namespace App\Services;

class Rubrics
{
    public static function all(): array
    {
        return json_decode(file_get_contents(resource_path('rubrics.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
