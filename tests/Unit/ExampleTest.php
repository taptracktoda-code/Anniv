<?php

namespace Tests\Unit;

use App\Models\WebsiteSetting;
use App\Services\WebsiteContent;
use Tests\TestCase;

class ExampleTest extends TestCase
{
    public function test_features_default_to_enabled_except_notification(): void
    {
        $service = new WebsiteContent;
        $settings = new WebsiteSetting(['feature_settings' => ['songs' => false, 'notify' => true]]);
        $this->assertFalse($service->enabled($settings, 'songs'));
        $this->assertTrue($service->enabled($settings, 'notify'));
        $this->assertTrue($service->enabled($settings, 'counter'));
        $this->assertFalse($service->enabled(new WebsiteSetting, 'notify'));
    }
}
