<?php
/**
 * Core helper functions for Kian Theme
 */

if (!defined('ABSPATH')) {
    exit;
}

if (!function_exists('kian_array_get')) {
    function kian_array_get(array $array, $key, $default = null) {
        if ($key === null || $key === '') {
            return $array;
        }
        $segments = is_array($key) ? $key : explode('.', (string) $key);
        $value = $array;
        foreach ($segments as $segment) {
            if (is_array($value) && array_key_exists($segment, $value)) {
                $value = $value[$segment];
            } else {
                return $default;
            }
        }
        return $value;
    }
}

if (!function_exists('kian_get_option')) {
    /**
     * Get a Kian theme option from wp_options (array stored under 'kian_settings').
     */
    function kian_get_option($key = null, $default = null) {
        $settings = get_option('kian_settings', []);
        if (!is_array($settings)) {
            $settings = [];
        }
        if ($key === null) {
            return $settings;
        }
        return kian_array_get($settings, $key, $default);
    }
}

if (!function_exists('kian_update_options')) {
    /**
     * Merge and persist Kian settings.
     */
    function kian_update_options(array $newSettings): bool {
        $current = get_option('kian_settings', []);
        if (!is_array($current)) {
            $current = [];
        }
        $merged = array_replace_recursive($current, $newSettings);
        return (bool) update_option('kian_settings', $merged);
    }
}

if (!function_exists('kian_get_active_modules')) {
    /**
     * Return active module ids.
     */
    function kian_get_active_modules(): array {
        $mods = get_option('kian_modules', []);
        if (is_array($mods)) {
            return array_keys(array_filter($mods));
        }
        return [];
    }
}

if (!function_exists('kian_is_rtl')) {
    function kian_is_rtl(): bool {
        return function_exists('is_rtl') ? (bool) is_rtl() : false;
    }
}
