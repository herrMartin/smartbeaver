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

// GD cannot encode an indexed PNG directly as WebP or AVIF. WordPress's
// full-frame crop expands the palette into a true-color surface with alpha.
function sb_expand_palette($editor,$path){
    if(!($editor instanceof \WP_Image_Editor_GD)||file_get_contents($path,false,null,25,1)!=="\x03")return;
    $dims=$editor->get_size();
    if(is_wp_error($editor->crop(0,0,$dims['width'],$dims['height'])))throw new \RuntimeException('encode');
}
function sb_png_animated($path){
    return sb_png_header($path,false)===true;
}
function sb_png_profile($path){
    $profile=sb_png_header($path,true);
    if($profile===true)throw new \RuntimeException('animated');
    return $profile;
}
function sb_png_header($path,$readProfile){
    // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Inspect PNG chunk headers without decoding the image.
    $stream=fopen($path,'rb');
    if(!$stream)throw new \RuntimeException('image');
    try{
        if(fread($stream,8)!=="\x89PNG\r\n\x1a\n")throw new \RuntimeException('image');
        $profile='';
        while(strlen($header=fread($stream,8))===8){
            $type=substr($header,4);
            if($type==='acTL')return true;
            if($type==='IDAT')return $profile;
            if($type==='iCCP'&&$readProfile){
                $length=unpack('N',$header)[1];
                if($length<4||$length>4194304||!function_exists('gzuncompress'))throw new \RuntimeException('color_profile');
                $chunk=fread($stream,$length);
                $offset=strpos($chunk,"\0");
                if(!$offset||($chunk[$offset+1]??'')!=="\0"||!($profile=@gzuncompress(substr($chunk,$offset+2),4194304))
                    ||substr($profile,36,4)!=='acsp'||fseek($stream,4,SEEK_CUR)!==0)throw new \RuntimeException('color_profile');
                continue;
            }
            if(fseek($stream,unpack('N',$header)[1]+4,SEEK_CUR)!==0)break;
        }
    }finally{
        sb_webp_close($stream);
    }
    throw new \RuntimeException('image');
}

// Compare opacity on the same small grid, taking the selected source rectangle
// into account. Decode one image at a time to avoid retaining two large bitmaps.
function sb_alpha_grid($path,$mime,$crop){
    $read='imagecreatefrom'.substr($mime,6);
    $grid=[];
    if(function_exists($read)&&sb_care_fits(wp_getimagesize($path),6)){
        $in=@$read($path);
        if($in){
            [$x,$y,$w,$h]=$crop??[0,0,imagesx($in),imagesy($in)];
            $small=imagecreatetruecolor(32,32);
            imagealphablending($small,false);
            if(!imagecopyresampled($small,$in,0,0,$x,$y,32,32,$w,$h))throw new \RuntimeException('alpha');
            for($y=0;$y<32;$y++)for($x=0;$x<32;$x++)$grid[]=imagecolorat($small,$x,$y)>>24;
            return $grid;
        }
    }
    if(!class_exists('Imagick'))throw new \RuntimeException('alpha');
    $im=new \Imagick();
    try{
        $im->readImage($path);
        if(!$im->getImageAlphaChannel())return array_fill(0,1024,0);
        if($crop){
            [$x,$y,$w,$h]=$crop;
            $im->cropImage($w,$h,$x,$y);
            $im->setImagePage(0,0,0,0);
        }
        $im->resizeImage(32,32,\Imagick::FILTER_BOX,1);
        foreach($im->exportImagePixels(0,0,32,32,'A',\Imagick::PIXEL_CHAR) as $alpha)$grid[]=(255-$alpha)/2;
        if(count($grid)!==1024)throw new \RuntimeException('alpha');
        return $grid;
    }finally{$im->clear();}
}
function sb_check_transparency($source,$out,$inMime,$outMime,$crop=null){
    $before=sb_alpha_grid($source,$inMime,$crop);
    $after=sb_alpha_grid($out,$outMime,null);
    if((max($before)>0&&max($after)===0)||abs(array_sum($before)-array_sum($after))>4*count($before))
        throw new \RuntimeException('alpha');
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
            ||!in_array(substr($header,12,4),['VP8 ','VP8L','VP8X'],true))throw new \RuntimeException('color_profile');
        $extended=substr($header,12,4)==='VP8X';
        $image_bytes=unpack('V',substr($header,16,4))[1];
        if(!$extended&&$bytes!==20+$image_bytes+($image_bytes%2))throw new \RuntimeException('color_profile');
        $width=substr(pack('V',$size[0]-1),0,3);
        $height=substr(pack('V',$size[1]-1),0,3);
        $flags=32;
        if($extended){
            $extra=fread($source,10);
            if($image_bytes!==10||strlen($extra)!==10||(ord($extra[0])&34))throw new \RuntimeException('color_profile');
            $flags|=ord($extra[0]);
        }elseif(substr($header,12,4)==='VP8L'){
            $lossless=fread($source,5);
            if(strlen($lossless)!==5||fseek($source,20)!==0)throw new \RuntimeException('color_profile');
            $flags|=ord($lossless[4])&16;
        }
        $chunks="VP8X".pack('V',10).chr($flags)."\0\0\0".$width.$height
            .'ICCP'.pack('V',strlen($icc)).$icc.(strlen($icc)%2?"\0":'');
        $prefix='RIFF'.pack('V',$bytes-8+strlen($chunks)-($extended?18:0)).'WEBP'.$chunks.($extended?'':substr($header,12));
        $target=dirname($path).'/sb-'.wp_generate_password(24,false).'.webp';
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fopen -- Exclusive temporary output avoids touching the original JPEG or any existing WebP.
        $output=fopen($target,'xb');
        // phpcs:ignore WordPress.WP.AlternativeFunctions.file_system_operations_fwrite -- Write the binary RIFF header to the exclusive temporary stream.
        if(!$output||fwrite($output,$prefix)!==strlen($prefix)||stream_copy_to_stream($source,$output)!==$bytes-($extended?30:20)){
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
