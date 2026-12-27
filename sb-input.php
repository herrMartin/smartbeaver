<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Transport validation for JSON, block source and structured fields. Parsing
// and per-field allowlists follow in the handler for the verified action.
// Text sanitization before parsing would damage URL escapes or block markers.
function sb_transport_text($value){
    if(!is_string($value)||str_contains($value,"\0")||!wp_is_valid_utf8($value))return false;
    return $value;
}
function sb_document_root_path($value){
    if(!is_string($value)||$value===''||str_contains($value,"\0"))return false;
    if(!path_is_absolute($value)&&!(PHP_OS_FAMILY==='Windows'&&preg_match('~^[A-Za-z]:/~',$value)))return false;
    $dir=realpath($value);
    return $dir&&is_dir($dir)&&dirname($dir)!==$dir?$dir:false;
}
