<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Match only recorded, local source images and deterministic WordPress or SmartBeaver names.
// A name, an aspect ratio or a difference hash alone cannot identify a photograph.
function sb_care_size_decode($path,$mime){
    $info=sb_care_picture($path);
    sb_care_guard($info&&$info['mime']===$mime&&sb_care_fits($info,16)&&filesize($path)<=16777216,'sizeDecode');
    sb_care_guard(function_exists('imagecreatefromstring'),'sizeDecode');
    if($mime==='image/png')sb_care_guard(!sb_png_animated($path),'sizeDecode');
    $data=@file_get_contents($path);
    sb_care_guard($data&&($mime!=='image/webp'||substr($data,12,4)!=='VP8X'||(isset($data[20])&&!(ord($data[20])&2))),'sizeDecode');
    $im=@imagecreatefromstring($data);
    sb_care_guard($im&&imagesx($im)===$info[0]&&imagesy($im)===$info[1],'sizeDecode');
    return $im;
}
function sb_care_size_sample($im,$crop){
    $out=imagecreatetruecolor(48,48);
    imagealphablending($out,false);
    sb_care_guard(imagecopyresampled($out,$im,0,0,$crop[2],$crop[3],48,48,$crop[6],$crop[7]),'sizeDecode');
    return $out;
}
function sb_care_size_compare($im,$candidate,$crop){
    $a=sb_care_size_sample($im,$crop);
    $b=sb_care_size_sample($candidate,[0,0,0,0,0,0,imagesx($candidate),imagesy($candidate)]);
    $sum=0;$outliers=0;$low=255;$high=0;
    for($y=0;$y<48;$y++)for($x=0;$x<48;$x++){
        $p=imagecolorat($a,$x,$y);$q=imagecolorat($b,$x,$y);
        $light=(($p>>16)&255)*.299+(($p>>8)&255)*.587+($p&255)*.114;
        $low=min($low,$light);$high=max($high,$light);
        $delta=abs(($p&255)-($q&255))+abs((($p>>8)&255)-(($q>>8)&255))+abs((($p>>16)&255)-(($q>>16)&255));
        if(abs(($p>>24)-($q>>24))>4||$delta>150)return false;
        if($delta>45)$outliers++;
        $sum+=$delta;
    }
    // Require detail across the frame and limit both typical and local colour error.
    return $high-$low>=24&&$outliers<=23&&$sum<=48*48*12;
}
function sb_care_size_hash($file){
    $hash=$file?@hash_file('sha256',$file):false;
    sb_care_guard($hash,'changed');
    return $hash;
}
function sb_care_size_file($id,$alias,$w,$h,$ext){
    return 'sb-'.$id.'-'.substr(hash('sha256',$alias),0,12).'-'.$w.'x'.$h.'.'.$ext;
}
function sb_care_size_data($path,$w,$h,$mime){
    return ['file'=>wp_basename($path),'width'=>$w,'height'=>$h,'mime-type'=>$mime,'filesize'=>filesize($path)];
}
function sb_care_sizes_plan($id,$base,$record,$info,$rules){
    $old=$base['old'];$m=$old['meta'];$mime=$old['mime'];
    if(!in_array($mime,['image/webp','image/jpeg','image/png'],true)||!$record['main']
        ||!in_array($old['history'],['',[]],true)||isset($record['issues']['overlap']))return null;
    if(!$old['exists'])$m=[];
    if(!is_array($m))return null;
    foreach(['file'=>$old['rel'],'width'=>$info[0],'height'=>$info[1]] as $field=>$value){
        if(!array_key_exists($field,$m))$m[$field]=$value;
        elseif($field==='file'?$m[$field]!==$value:(!is_numeric($m[$field])||(int)$m[$field]!==$value))return null;
    }
    $sizes=$m['sizes']??[];
    if(!is_array($sizes)){
        if(!in_array($sizes,[false,'',0,'0'],true))return null;
        $sizes=[];
    }elseif($sizes&&$record['issues'])return null;
    $main=$record['main'];$name=wp_basename($main);$ext=pathinfo($name,PATHINFO_EXTENSION);
    $folder=dirname($old['rel'])==='.'?'':dirname($old['rel']).'/';
    $stem=pathinfo($name,PATHINFO_FILENAME);
    if(preg_match('/-e\d{10,}$/D',$stem))return null;
    if(!empty($m['original_image'])&&!is_string($m['original_image']))return null;
    if(!$old['exists']&&str_ends_with($stem,'-scaled')){
        $src=substr($stem,0,-7).'.'.$ext;
        if(!sb_care_local($folder.$src))return null;
        $m['original_image']=$src;
    }
    $sources=[$name=>[$info[0],$info[1]]];
    $original=$m['original_image']??'';
    if($original!==''){
        if(!sb_media_filename($original)||$name!==pathinfo($original,PATHINFO_FILENAME).'-scaled.'.$ext
            ||pathinfo($original,PATHINFO_EXTENSION)!==$ext)return null;
        $originalInfo=sb_care_picture(sb_care_local($folder.$original));
        if(!$originalInfo||$originalInfo['mime']!==$mime||!sb_ratio_ok($m,$originalInfo[0],$originalInfo[1])
            ||$originalInfo[0]<$info[0]||$originalInfo[1]<$info[1])return null;
        $sources[$original]=[$originalInfo[0],$originalInfo[1]];
        $stem=pathinfo($original,PATHINFO_FILENAME);
    }
    $catalog=$rules[1]??(wp_get_registered_image_subsizes()+sb_preview_sizes());
    $keys=['thumbnail','medium','medium_large','large','1536x1536','2048x2048'];
    $specs=[];$matches=[];$occupied=[];$missing=[];
    foreach($sizes as $alias=>$s){
        if(!is_array($s)||!sb_media_filename($s['file']??''))return null;
        $occupied[$s['file']]=true;
        if(!sb_care_local($folder.$s['file'])){
            if($mime!=='image/webp'||!in_array($alias,$keys,true)||is_link(dirname($main).'/'.$s['file']))return null;
            $missing[$alias]=$s;
        }
    }
    foreach(array_merge($keys,array_keys(sb_preview_sizes())) as $alias){
        if(!isset($catalog[$alias])||(isset($sizes[$alias])&&!isset($missing[$alias]))||isset($rules[0][$alias]))continue;
        $spec=$catalog[$alias];
        $smart=str_starts_with($alias,'smartbeaver-');
        if(!empty($spec['crop'])&&$alias!=='thumbnail')continue;
        foreach($sources as $src=>[$width,$height]){
            $dim=image_resize_dimensions($width,$height,(int)$spec['width'],(int)$spec['height'],$spec['crop']??false);
            if(!$dim||$dim[4]<1||$dim[5]<1||$dim[4]>$info[0]||$dim[5]>$info[1])continue;
            [$w,$h]=[$dim[4],$dim[5]];
            $standard=$stem."-{$w}x{$h}.".$ext;
            $special=sb_care_size_file($id,$alias,$w,$h,$ext);
            if(isset($missing[$alias])){
                $prior=$missing[$alias];
                if($prior['file']!==$standard||[(int)$prior['width'],(int)$prior['height']]!==[$w,$h]
                    ||($prior['mime-type']??$mime)!==$mime)continue;
            }
            if(!$smart||($alias==='smartbeaver-preview-640'&&$info[0]>=960))$specs[$alias]=[$special,$src,$dim];
            foreach($smart?[$special]:[$standard,$special] as $file){
                if(isset($occupied[$file]))continue;
                $path=dirname($main).'/'.$file;
                if(!file_exists($path)&&!is_link($path))continue;
                sb_care_guard(sb_care_local($folder.$file),'sizeConflict');
                $matches[$alias][$file]=[$src,$dim];
            }
        }
    }
    if(!$matches&&!$missing)return null;
    if(array_diff_key($missing,$specs))return null;
    foreach(array_diff_key($sizes,$missing) as $s){
        $actual=sb_care_picture(sb_care_local($folder.$s['file']));
        if(!$actual||[$actual[0],$actual[1],$actual['mime']]!==[(int)$s['width'],(int)$s['height'],$s['mime-type']??$mime])return null;
    }
    $plan=$base+['next'=>$old,'checks'=>[],'make'=>[],'adopt'=>[],'folder'=>$folder];
    $plan['next']['exists']=true;
    $plan['next']['meta']=$m;
    $plan['next']['meta']['sizes']=$sizes;
    $files=[$main];
    foreach($sources as $file=>$dims){
        $path=sb_care_local($folder.$file);
        $plan['checks'][$file]=sb_care_size_hash($path);
        $files[]=$path;
    }
    foreach($matches as $alias=>$options){
        sb_care_guard(count($options)===1,'sizeConflict');
        $file=array_key_first($options);
        sb_care_guard(!isset($plan['adopt'][$file]),'sizeConflict');
        [$src,$dim]=$options[$file];
        $path=sb_care_local($folder.$file);$actual=sb_care_picture($path);
        sb_care_guard($actual&&[$actual[0],$actual[1],$actual['mime']]===[$dim[4],$dim[5],$mime],'sizeConflict');
        $files[]=$path;
        $plan['adopt'][$file]=$alias;
        $plan['checks'][$file]=sb_care_size_hash($path);
        $plan['next']['meta']['sizes'][$alias]=array_replace($sizes[$alias]??[],sb_care_size_data($path,$dim[4],$dim[5],$mime));
        unset($specs[$alias]);
    }
    // Generated copies use a separate, stable name. Never overwrite an unknown file.
    $used=[];
    foreach($plan['next']['meta']['sizes'] as $alias=>$s)if(!isset($missing[$alias]))$used[$s['width'].'x'.$s['height']]=true;
    foreach($specs as $alias=>[$file,$src,$dim]){
        $wh=$dim[4].'x'.$dim[5];
        if(isset($used[$wh])&&!isset($missing[$alias]))continue;
        $dest=dirname($main).'/'.$file;
        sb_care_guard(!isset($occupied[$file])&&!file_exists($dest)&&!is_link($dest),'sizeConflict');
        $files[]=$dest;$used[$wh]=true;
        $plan['make'][$alias]=[$file,$src,$dim];
    }
    if(!$plan['adopt']&&!$plan['make'])return null;
    if($plan['make']){
        $encoder=match($mime){'image/webp'=>'imagewebp','image/jpeg'=>'imagejpeg','image/png'=>'imagepng'};
        sb_care_guard(function_exists($encoder),'sizeDecode');
    }
    if($mime==='image/jpeg'&&function_exists('exif_read_data')){
        foreach(array_keys($sources) as $source){
            $exif=@exif_read_data(sb_care_local($folder.$source),'IFD0');
            sb_care_guard((int)($exif['Orientation']??1)<=1,'sizeConflict');
        }
    }
    sb_webp_check_paths($files,$id);
    $images=[];
    foreach($sources as $src=>$dims)$images[$src]=sb_care_size_decode(sb_care_local($folder.$src),$mime);
    if($original!==''){
        $crop=[0,0,0,0,0,0,$sources[$original][0],$sources[$original][1]];
        sb_care_guard(sb_care_size_compare($images[$original],$images[$name],$crop),'sizeConflict');
    }
    foreach($matches as $alias=>$options){
        $file=array_key_first($options);[$src,$dim]=$options[$file];
        $candidate=sb_care_size_decode(sb_care_local($folder.$file),$mime);
        sb_care_guard(sb_care_size_compare($images[$src],$candidate,$dim),'sizeConflict');
        unset($candidate);
    }
    return $plan;
}
function sb_care_sizes_offer(&$row,&$plans,$base,$record,$info,$rules){
    try{
        $plan=sb_care_sizes_plan($row['id'],$base,$record,$info,$rules);
        if(!$plan)return false;
        $row['findings'][]='sizes';
        $row['sizeRepair']=['linked'=>array_values($plan['adopt']),'created'=>array_keys($plan['make']),
            'files'=>array_map(static fn($file)=>$plan['folder'].$file,array_keys($plan['adopt']))];
        sb_care_offer($row,$plans,'sizes',$plan);
    }catch(\Throwable $error){
        $row['findings'][]=in_array($error->getMessage(),['shared','sizeConflict','sizeDecode','ambiguous'],true)?$error->getMessage():'partial';
    }
    return true;
}

// Write only new previews. Exclusive creation also protects files that appeared after the scan.
function sb_care_size_create($from,$dest,$dim,$mime){
    $im=sb_care_size_decode($from,$mime);
    $out=imagecreatetruecolor($dim[4],$dim[5]);
    imagealphablending($out,false);imagesavealpha($out,true);
    sb_care_guard(imagecopyresampled($out,$im,...$dim),'editor');
    $handle=@fopen($dest,'xb');
    sb_care_guard($handle,'conflict');
    try{
        $ok=match($mime){
            'image/webp'=>function_exists('imagewebp')&&imagewebp($out,$handle,82),
            'image/jpeg'=>function_exists('imagejpeg')&&imagejpeg($out,$handle,85),
            'image/png'=>function_exists('imagepng')&&imagepng($out,$handle)
        };
        sb_care_guard($ok,'write');
    }finally{if(is_resource($handle))fclose($handle);}
    unset($out);
    clearstatcache(true,$dest);
    $actual=sb_care_picture($dest);
    sb_care_guard($actual&&[$actual[0],$actual[1],$actual['mime']]===[$dim[4],$dim[5],$mime],'write');
    sb_care_guard(sb_care_size_compare($im,sb_care_size_decode($dest,$mime),$dim),'write');
}
function sb_care_sizes_verify($id,$plan){
    $paths=[];
    foreach($plan['checks'] as $name=>$hash){
        $local=sb_care_local($plan['folder'].$name);
        sb_care_guard($local&&sb_care_size_hash($local)===$hash);
        $paths[]=$local;
    }
    sb_webp_check_paths($paths,$id);
}
function sb_care_sizes_commit($key,$entry,$plan,$main){
    $id=$entry['id'];$mime=$plan['old']['mime'];
    sb_care_guard(sb_care_snapshot($id)===$plan['old']);
    sb_care_sizes_verify($id,$plan);
    if($plan['make']&&function_exists('disk_free_space')){
        $free=@disk_free_space(dirname($main));
        $pixels=0;
        foreach($plan['make'] as [,, $dim])$pixels+=$dim[4]*$dim[5];
        sb_care_guard($free===false||$free>33554432+4*$pixels,'space');
    }
    foreach($plan['make'] as $alias=>[$file,$src,$dim]){
        $dest=dirname($main).'/'.$file;
        sb_webp_check_paths([$dest],$id);
        sb_care_size_create(sb_care_local($plan['folder'].$src),$dest,$dim,$mime);
        $plan['checks'][$file]=sb_care_size_hash($dest);
        $plan['next']['meta']['sizes'][$alias]=array_replace($plan['next']['meta']['sizes'][$alias]??[],
            sb_care_size_data($dest,$dim[4],$dim[5],$mime));
    }
    // Store both snapshots and file digests before touching the one metadata record.
    sb_care_remember($key,$entry+['plan'=>$plan]);
    sb_care_sizes_verify($id,$plan);
    try{
        sb_care_set($id,$plan['old'],$plan['next']);
        sb_care_sizes_verify($id,$plan);
        sb_care_guard(sb_media_complete($id),'write');
        // Front-end filters can hide new sizes even after the underlying record was saved.
        $visible=wp_get_attachment_metadata($id);
        foreach(array_merge(array_values($plan['adopt']),array_keys($plan['make'])) as $alias){
            $expected=$plan['next']['meta']['sizes'][$alias];
            $actual=$visible['sizes'][$alias]??[];
            sb_care_guard(($actual['file']??'')===$expected['file']&&(int)($actual['width']??0)===$expected['width']
                &&(int)($actual['height']??0)===$expected['height'],'write');
        }
    }catch(\Throwable $error){
        // Roll back only our own exact write, never an intervening edit.
        if(sb_care_snapshot($id)===$plan['next'])sb_care_set($id,$plan['next'],$plan['old']);
        if(sb_care_snapshot($id)===$plan['old'])delete_option(sb_care_key($key));
        throw $error;
    }
}
function sb_care_sizes_auto($row,$rules){
    try{
        sb_care_apply($row['id'],'sizes',$row['actions']['sizes']);
        $plans=[];
        $fresh=sb_care_media($row['id'],$plans,$rules);
        $fresh['restoredSizes']=$row['sizeRepair'];
        return $fresh;
    }catch(\Throwable $error){
        unset($row['actions']['sizes'],$row['sizeRepair']);
        $row['findings']=[in_array($error->getMessage(),['shared','changed','write','backup','space','sizeConflict','sizeDecode','busy'],true)
            ?$error->getMessage():'review'];
        return $row;
    }
}
