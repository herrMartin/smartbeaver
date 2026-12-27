<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

/**
 * WordPress and cache-plugin contracts used by SmartBeaver.
 *
 * The PHP identifiers belong to SmartBeaver. Their values belong to the
 * external APIs and must match exactly on registration, dispatch and removal.
 */
final class SmartBeaver_Integrations {
    public const MENU_UPDATED      = 'wp_update_nav_menu';
    public const IMAGE_SIZES       = 'intermediate_image_sizes_advanced';
    public const PAGE_CACHE_BYPASS = 'DONOTCACHEPAGE';

    /** @var array<string, array{0: string, 1: array}> Provider => [action, arguments]. */
    public const PURGES = [
        'breeze'    => ['breeze_clear_all_cache', []],
        'enabler'   => ['cache_enabler_clear_site_cache', []],
        'litespeed' => ['litespeed_purge_all', ['SmartBeaver']],
        'spc'       => ['swcfpc_purge_cache', [[]]],
    ];

    private function __construct() {}

    // SmartBeaver also listens for Breeze. Only the vendor's callback
    // indicates an available purge service, not our own listener.
    public static function breezeReady(): bool {
        $action = self::PURGES['breeze'][0];
        foreach (($GLOBALS['wp_filter'][$action]->callbacks ?? []) as $group) {
            foreach ($group as $listener) {
                $callback = $listener['function'] ?? null;
                if (is_array($callback) && ($callback[0] ?? null) instanceof \Breeze_Admin
                    && ($callback[1] ?? '') === $action) {
                    return true;
                }
            }
        }
        return false;
    }
}

// Preserve the constants exposed in 2.3.10 R4 for existing integrations.
const SB_MENU_UPDATED = SmartBeaver_Integrations::MENU_UPDATED;
const SB_IMAGE_SIZES  = SmartBeaver_Integrations::IMAGE_SIZES;
const SB_PURGE_HOOKS  = SmartBeaver_Integrations::PURGES;

function sb_signal_cache(string $provider): bool {
    if (!isset(SmartBeaver_Integrations::PURGES[$provider])) {
        return false;
    }
    do_action(
        SmartBeaver_Integrations::PURGES[$provider][0],
        ...SmartBeaver_Integrations::PURGES[$provider][1]
    );
    return true;
}
