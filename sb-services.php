<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// The inventory is public and contains no credentials. Trust only the two
// documented API paths, even when the file is incomplete after an update.
// Check the complete Cloudflare Turnstile inventory in sb-services.json
// before enqueuing the widget or sending any secrets. This also pins the
// dashboard, privacy and terms links. Whitespace and line endings may vary.
// Release fingerprint: SHA-256 of the UTF-8 compact JSON with unescaped slashes.
function sb_service_inventory_matches(array $data): bool {
    $json=wp_json_encode($data,JSON_UNESCAPED_SLASHES|JSON_UNESCAPED_UNICODE);
    return is_string($json)&&hash_equals(
        '8a911f856f12dc1a4fb9b978d0118fd34a10334d89e0c7dafb1a1c3bcb96e11b',
        hash('sha256',$json)
    );
}
function sb_service_inventory(): array {
    static $inventory;
    if(!isset($inventory)){
        $file=__DIR__.'/sb-services.json';
        $data=is_file($file)?wp_json_file_decode($file,['associative'=>true]):null;
        $inventory=is_array($data)&&sb_service_inventory_matches($data)?$data:[];
    }
    return $inventory;
}
function sb_valid_turnstile_endpoint($url,string $resource): bool {
    if(!is_string($url)||!in_array($resource,['api.js','siteverify'],true))return false;
    $host=sb_service_inventory()['turnstile']['apiHost']??null;
    if(!is_string($host)||!filter_var($host,FILTER_VALIDATE_DOMAIN,FILTER_FLAG_HOSTNAME))return false;
    return $url==='https://'.$host.'/turnstile/v0/'.$resource;
}
function sb_turnstile_descriptor(): array {
    static $config;
    if(isset($config))return $config;
    $inventory=sb_service_inventory();
    $info=$inventory['turnstile']??null;
    if(!is_array($info)||!sb_valid_turnstile_endpoint($info['widget']['src']??null,'api.js')
        ||!sb_valid_turnstile_endpoint($info['verify']??null,'siteverify')
        ||!array_key_exists('version',$info['widget'])||$info['widget']['version']!==null)return $config=[];
    return $config=$info;
}
function sb_turnstile_links(): void {
    $info=sb_turnstile_descriptor();
    if(!$info){
        echo '<p role="alert">'.esc_html(sb_i('Die Turnstile-Konfiguration fehlt. Bitte installiere das vollständige Plugin-Paket.','Turnstile configuration unavailable. Please install the complete plugin package.',__('Turnstile configuration unavailable. Please install the complete plugin package.','smartbeaver'))).'</p>';
        return;
    }
    foreach(['dashboard'=>'Dashboard','privacy'=>sb_i('Datenschutz','Privacy',__('Privacy','smartbeaver')),'terms'=>sb_i('Bedingungen','Terms',__('Terms','smartbeaver'))] as $key=>$label){
        $url=$info[$key]??'';
        if(!is_string($url)||!in_array(wp_parse_url($url,PHP_URL_HOST),(array)($info['informationHosts']??[]),true))continue;
        echo '<a href="'.esc_url($url,['https']).'" target="_blank" rel="noopener noreferrer">'.esc_html($label).'</a> ';
    }
}
