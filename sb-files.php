<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// These directories contain local GD files. Do not initialize a remote transfer
// or replace the global filesystem used by other plugins on this request.
function sb_local_files(): \WP_Filesystem_Direct {
    static $files;
    if(!$files){
        require_once ABSPATH.'wp-admin/includes/class-wp-filesystem-base.php';
        require_once ABSPATH.'wp-admin/includes/class-wp-filesystem-direct.php';
        $files=new class(null) extends \WP_Filesystem_Direct {
            // Core's normal fallback would publish a partial file and then
            // remove the source. Same-directory moves must instead fail intact.
            public function copy($source,$destination,$overwrite=false,$mode=false){
                return false;
            }
        };
    }
    return $files;
}
function sb_remove_empty_dir($dir): bool {
    return is_dir($dir)&&!is_link($dir)&&sb_local_files()->rmdir($dir,false);
}

// Keep binary operations bounded even on hosts with a small memory limit.
// Exclusive creation and advisory locks are required for concurrent jobs.
function sb_exclusive_file($path){
    if(is_link($path)||wp_is_stream($path))return false;
    try{return new \SplFileObject($path,'xb');}
    catch(\RuntimeException $error){return false;}
}
function sb_webp_close(&$file): void {
    // All callers own the sole reference. Release before deleting or moving on Windows.
    $file=null;
}
function sb_write_bytes(\SplFileObject $target,string $bytes): bool {
    $left=strlen($bytes);
    while($left>0){
        $written=$target->fwrite($bytes);
        if(!$written)return false;
        $left-=$written;
        if($left)$bytes=substr($bytes,$written);
    }
    return true;
}
function sb_copy_stream(\SplFileObject $source,\SplFileObject $target,int $remaining): bool {
    if($remaining<0)return false;
    while($remaining>0){
        $block=$source->fread(min(65536,$remaining));
        if($block===false||$block===''||!sb_write_bytes($target,$block))return false;
        $remaining-=strlen($block);
    }
    return $source->fread(1)===''&&$source->eof()&&$target->fflush();
}
function readfile_to_stream_sb($path,\SplFileObject $target): bool {
    if(is_link($path)||wp_is_stream($path))return false;
    try{
        $source=new \SplFileObject($path,'rb');
        $stat=$source->fstat();
        return is_array($stat)&&sb_copy_stream($source,$target,$stat['size']);
    }catch(\RuntimeException $error){return false;}
}

// GD accepts a native resource or a filename, neither of which can represent
// the already acquired SplFileObject. Drain encoded output in small blocks.
function sb_write_preview(\GdImage $out,\SplFileObject $handle,string $mime): bool {
    $valid=true;
    $level=ob_get_level();
    if(!ob_start(static function($chunk)use(&$valid,$handle){
        if($valid)$valid=sb_write_bytes($handle,$chunk);
        return '';
    },65536))return false;
    try{
        $success=match($mime){
            'image/webp'=>function_exists('imagewebp')&&imagewebp($out,null,82),
            'image/jpeg'=>function_exists('imagejpeg')&&imagejpeg($out,null,85),
            'image/png'=>function_exists('imagepng')&&imagepng($out,null),
            default=>false
        };
    }finally{
        if(ob_get_level()>$level)ob_end_flush();
    }
    return $success&&$valid&&$handle->fflush();
}
