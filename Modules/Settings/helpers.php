<?php

use Modules\Settings\Repositories\SettingsRepository;

if (! function_exists('settings')) {
    /**
     * Read a module's settings: the whole array, or one key (falling back to $default when it is not set).
     */
    function settings($module, $param = null, $default = null)
    {
        $settings = app(SettingsRepository::class);
        $settings = $settings->getModuleSettings($module);
        if ($settings) {
            $settingData = json_decode($settings->value, true);
            if (! $param) {
                return $settingData;
            }

            return isset($settingData[$param]) ? $settingData[$param] : $default;
        }

        return $param ? $default : null;
    }
}
