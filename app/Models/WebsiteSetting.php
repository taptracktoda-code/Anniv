<?php

namespace App\Models;

class WebsiteSetting extends AnniversaryRecord
{
    protected $table = 'website_settings';

    protected function casts(): array
    {
        return ['is_maintenance' => 'boolean', 'access_protection_enabled' => 'boolean', 'is_published' => 'boolean', 'feature_settings' => 'array', 'theme_settings' => 'array', 'date_invitation' => 'array'];
    }

    protected $hidden = ['access_password_hash'];
}
