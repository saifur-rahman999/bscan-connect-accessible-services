<?php

namespace App\Support;

final class Catalogue
{
    public static function terms(): array
    {
        return json_decode(file_get_contents(database_path('catalogue.json')), true, flags: JSON_THROW_ON_ERROR);
    }
}
