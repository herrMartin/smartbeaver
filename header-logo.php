<?php
namespace PortfolioStudio;

defined('ABSPATH') || exit;

function sb_uses_header_logo(): bool {
    $settings=configuration();
    return !empty($settings['logo'])||!empty($settings['pages']);
}
function sb_header_logo_id(): int {
    return (int)(configuration()['logo'] ?: get_theme_mod('custom_logo'));
}

function sb_header_logo_sizes(): array {
    return [160 => 'smartbeaver-logo-160', 320 => 'smartbeaver-logo-320'];
}

function sb_write_header_logo_webp(string $source, string $target, int $width, int $source_width): bool {
    // Keep an existing file from a concurrent request for the same source.
    if (sb_local_path($target)) {
        $info = wp_getimagesize($target);
        return (int)($info[0] ?? 0) === $width && ($info['mime'] ?? '') === 'image/webp';
    }

    $editor = wp_get_image_editor($source, ['output_mime_type' => 'image/webp']);
    if (is_wp_error($editor) || ($width < $source_width && is_wp_error($editor->resize($width, 0, false)))) {
        return false;
    }
    $editor->set_quality(84, ['mime_type' => 'image/webp']);
    require_once ABSPATH . 'wp-admin/includes/file.php';
    $temporary = wp_tempnam('smartbeaver-logo', trailingslashit(dirname($target)));
    if (!$temporary) {
        return false;
    }
    $output = $temporary . '.webp';
    $written = '';
    try {
        $saved = $editor->save($output, 'image/webp');
        if (is_wp_error($saved)) {
            return false;
        }
        $written = wp_normalize_path($saved['path'] ?? '');
        if ($written !== wp_normalize_path($output) || ($saved['mime-type'] ?? '') !== 'image/webp') {
            return false;
        }
        return sb_atomic_local_move($output, $target) || (bool)sb_local_path($target);
    } finally {
        if ($written !== wp_normalize_path($output) && str_starts_with($written, wp_normalize_path($temporary) . '.') && is_file($written)) {
            wp_delete_file($written);
        }
        if (is_file($output)) {
            wp_delete_file($output);
        }
        if (is_file($temporary)) {
            wp_delete_file($temporary);
        }
    }
}

function sb_generate_header_logo_sizes($metadata, $id) {
    if(!sb_uses_header_logo())return $metadata;
    if (!is_array($metadata) || (int)$id !== sb_header_logo_id()) {
        return $metadata;
    }

    $metadata['sizes'] = array_diff_key($metadata['sizes'] ?? [], array_flip(sb_header_logo_sizes()));
    $source = sb_local_path(get_attached_file($id, true));
    if (!$source) {
        return $metadata;
    }
    $source = wp_normalize_path($source);
    $info = wp_getimagesize($source);
    $source_width = (int)($info[0] ?? 0);
    $mime = $info['mime'] ?? '';
    // Keep unsupported and animated sources on the existing rendering path.
    if (!$source_width || !in_array($mime, ['image/jpeg', 'image/png', 'image/webp'], true)) {
        return $metadata;
    }
    if ($mime === 'image/png') {
        require_once __DIR__ . '/webp.php';
        try {
            if (sb_png_animated($source)) {
                return $metadata;
            }
        } catch (\RuntimeException $error) {
            return $metadata;
        }
    }
    if ($mime === 'image/webp') {
        $header = file_get_contents($source, false, null, 0, 21);
        if (is_string($header) && strlen($header) === 21 && substr($header, 12, 4) === 'VP8X' && (ord($header[20]) & 2)) {
            return $metadata;
        }
    }
    $fingerprint = hash_file('sha256', $source);
    if (!$fingerprint) {
        return $metadata;
    }

    $widths = [];
    $new_sizes = [];
    foreach (sb_header_logo_sizes() as $limit => $name) {
        $width = min($source_width, $limit);
        if (isset($widths[$width])) {
            continue;
        }
        $file = 'sb-logo-' . (int)$id . '-' . substr($fingerprint, 0, 20) . '-' . $width . '.webp';
        $path = dirname($source) . '/' . $file;
        if (!sb_write_header_logo_webp($source, $path, $width, $source_width)) {
            continue;
        }
        $data = wp_getimagesize($path);
        if ((int)($data[0] ?? 0) === $width && ($data['mime'] ?? '') === 'image/webp') {
            $widths[$width] = $name;
            $new_sizes[$name] = [
                'file' => $file,
                'width' => $width,
                'height' => (int)$data[1],
                'mime-type' => 'image/webp',
                'filesize' => (int)filesize($path),
            ];
        }
    }
    $metadata['sizes'] = $new_sizes + $metadata['sizes'];
    return $metadata;
}
add_filter('wp_update_attachment_metadata', __NAMESPACE__ . '\\sb_generate_header_logo_sizes', 10, 2);

function sb_prepare_header_logo(): bool {
    if(!sb_uses_header_logo())return false;
    $id = sb_header_logo_id();
    $metadata = $id ? wp_get_attachment_metadata($id, true) : false;
    // The metadata filter creates variants for the existing selected logo.
    return is_array($metadata) && (bool)wp_update_attachment_metadata($id, $metadata);
}

add_action('admin_init', static function () {
    if (!sb_uses_header_logo() || wp_doing_ajax() || !current_user_can('manage_options') || get_option('smartbeaver_ps_header_logo_migrated')) {
        return;
    }
    $updated = sb_prepare_header_logo();
    add_option('smartbeaver_ps_header_logo_migrated', 1, '', false);
    if ($updated) {
        sb_clear_cache();
    }
});

add_action('update_option_smartbeaver_ps_configuration', static function ($old, $new) {
    if ((empty($old['pages']) && !empty($new['pages'])) || (int)($old['logo'] ?? 0) !== (int)($new['logo'] ?? 0)) {
        sb_prepare_header_logo();
    }
}, 10, 2);
add_action('add_option_smartbeaver_ps_configuration', __NAMESPACE__ . '\\sb_prepare_header_logo', 10, 0);
add_action('after_setup_theme', static function () {
    add_action('update_option_theme_mods_' . get_stylesheet(), static function ($old, $new) {
        if (empty(configuration()['logo']) && (int)($old['custom_logo'] ?? 0) !== (int)($new['custom_logo'] ?? 0)) {
            sb_prepare_header_logo();
        }
    }, 10, 2);
    add_action('add_option_theme_mods_' . get_stylesheet(), static function () {
        if (empty(configuration()['logo'])) {
            sb_prepare_header_logo();
        }
    }, 10, 0);
});

function sb_header_logo_image(): array {
    $id = sb_header_logo_id();
    $metadata = $id ? wp_get_attachment_metadata($id) : [];
    $candidates = [];
    foreach (sb_header_logo_sizes() as $name) {
        $size = $metadata['sizes'][$name] ?? [];
        if (($size['mime-type'] ?? '') === 'image/webp' && ($size['width'] ?? 0) > 0) {
            $image = wp_get_attachment_image_src($id, $name);
            if ($image && $image[3]) {
                $candidates[(int)$size['width']] = [$image[0], (int)$size['height']];
            }
        }
    }
    if (!$candidates) {
        return ['src' => logo_url(), 'width' => 72, 'height' => 72, 'srcset' => '', 'sizes' => ''];
    }

    ksort($candidates, SORT_NUMERIC);
    $srcset = [];
    foreach ($candidates as $width => [$url]) {
        $srcset[] = $url . ' ' . $width . 'w';
    }
    $width = array_key_first($candidates);
    [$src, $height] = $candidates[$width];
    $desktop = sb_logo_width(configuration()['logo_width']);
    $mobile = max(36, min(84, (int)ceil($desktop * .667)));
    $tablet = max(36, min(72, (int)ceil($desktop * .58)));
    return [
        'src' => $src, 'width' => $width, 'height' => $height, 'srcset' => implode(', ', $srcset),
        'sizes' => "(max-width: 700px) {$mobile}px, (max-width: 1100px) and (orientation: portrait) {$tablet}px, {$desktop}px",
    ];
}
