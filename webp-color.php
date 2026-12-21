<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// phpcs:disable WordPress.WP.AlternativeFunctions.file_system_operations_fread -- Binary header reads operate on open local streams. The WP filesystem API reads whole files.
function sb_jpeg_icc($path){
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Stream the headers of the validated local JPEG without reading its pixels.
    $stream=fopen($path,'rb');
    if(!$stream)throw new \RuntimeException('color_profile');
    $parts=[];
    $total=0;
    try{
        if(fread($stream,2)!=="\xff\xd8")throw new \RuntimeException('color_profile');
        while(fread($stream,1)==="\xff"){
            do{$marker=fread($stream,1);}while($marker==="\xff");
            if($marker===''||$marker==="\xda"||$marker==="\xd9")break;
            $length=fread($stream,2);
            $length=strlen($length)===2?unpack('n',$length)[1]-2:-1;
            if($length<0)throw new \RuntimeException('color_profile');
            if($marker!=="\xe2"||$length<14){
                if(fseek($stream,$length,SEEK_CUR)!==0)throw new \RuntimeException('color_profile');
                continue;
            }
            $segment=fread($stream,$length);
            if(strlen($segment)!==$length)throw new \RuntimeException('color_profile');
            if(!str_starts_with($segment,"ICC_PROFILE\0"))continue;
            $index=ord($segment[12]);
            $count=ord($segment[13]);
            if(!$index||$index>$count||isset($parts[$index])||($total&&$total!==$count)){
                throw new \RuntimeException('color_profile');
            }
            $total=$count;
            $parts[$index]=substr($segment,14);
        }
    }finally{
        sb_webp_close($stream);
    }
    if(!$total)return '';
    if(count($parts)!==$total)throw new \RuntimeException('color_profile');
    ksort($parts);
    $icc=implode('',$parts);
    if(strlen($icc)<132||substr($icc,36,4)!=='acsp'||unpack('N',$icc)[1]!==strlen($icc)){
        throw new \RuntimeException('color_profile');
    }
    return $icc;
}

function sb_png_animated($path){
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Inspect PNG chunk headers without decoding the image.
    $stream=fopen($path,'rb');
    if(!$stream)throw new \RuntimeException('image');
    try{
        if(fread($stream,8)!=="\x89PNG\r\n\x1a\n")throw new \RuntimeException('image');
        while(strlen($header=fread($stream,8))===8){
            $type=substr($header,4);
            if($type==='acTL')return true;
            if($type==='IDAT')return false;
            if(fseek($stream,unpack('N',$header)[1]+4,SEEK_CUR)!==0)break;
        }
    }finally{
        sb_webp_close($stream);
    }
    throw new \RuntimeException('image');
}

function sb_webp_rgb_copy($path,$icc,$size){
    if(substr($icc,16,4)!=='RGB ')throw new \RuntimeException('color_profile');
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Stream only the temporary WebP previously created by WordPress.
    $source=fopen($path,'rb');
    if(!$source)throw new \RuntimeException('color_profile');
    $target='';
    $output=null;
    try{
        $header=fread($source,20);
        $bytes=filesize($path);
        if(strlen($header)!==20||substr($header,0,4)!=='RIFF'||substr($header,8,4)!=='WEBP'
            ||!in_array(substr($header,12,4),['VP8 ','VP8L'],true))throw new \RuntimeException('color_profile');
        $image_bytes=unpack('V',substr($header,16,4))[1];
        if($bytes!==20+$image_bytes+($image_bytes%2))throw new \RuntimeException('color_profile');
        $width=substr(pack('V',$size[0]-1),0,3);
        $height=substr(pack('V',$size[1]-1),0,3);
        $chunks="VP8X".pack('V',10)."\x20\0\0\0".$width.$height
            .'ICCP'.pack('V',strlen($icc)).$icc.(strlen($icc)%2?"\0":'');
        $prefix='RIFF'.pack('V',$bytes-8+strlen($chunks)).'WEBP'.$chunks.substr($header,12);
        $target=dirname($path).'/sb-'.wp_generate_password(24,false).'.webp';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive temporary output avoids touching the original JPEG or any existing WebP.
        $output=fopen($target,'xb');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write the binary RIFF header to the exclusive temporary stream.
        if(!$output||fwrite($output,$prefix)!==strlen($prefix)||stream_copy_to_stream($source,$output)!==$bytes-20){
            throw new \RuntimeException('color_profile');
        }
    }catch(\Throwable $error){
        if($output){sb_webp_close($output);wp_delete_file($target);}
        throw $error;
    }finally{
        sb_webp_close($source);
    }
    sb_webp_close($output);
    return $target;
}
// phpcs:enable WordPress.WP.AlternativeFunctions.file_system_operations_fread
