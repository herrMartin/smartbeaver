<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Only explicitly listed settings are exposed. No generic option, action or filesystem API.
function sb_opt_mcp_schema($local=false){
    $enum=static fn($values)=>['type'=>'string','enum'=>$values];
    $number=static fn($min,$max)=>['type'=>'integer','minimum'=>$min,'maximum'=>$max];
    $bool=['type'=>'boolean'];
    $files=['type'=>'string','maxLength'=>2048,'description'=>'Comma-separated image size slugs, or auto or thumbnail alone. On a series use inherit to reset.'];
    $out=[];
    foreach(sb_lazy_modes() as $key=>$modes)$out['lazy_'.$key]=$enum($local?array_merge(['inherit'],$modes):$modes);
    if($local)return $out+['render_mode'=>$enum(['inherit','on','off']),'series_files'=>$files];
    $out+=[
        'webp_quality'=>$number(1,100),
        'render_scope'=>$enum(['off','home','all']),
        'render_forms'=>$bool,
        'render_font'=>['type'=>'string','maxLength'=>32,'description'=>'Choose a key from fonts or use an empty string for no extra preload.'],
        'mobile_menu_size'=>['type'=>'integer','enum'=>[44,48,56]],
        'mobile_viewer_size'=>['type'=>'integer','enum'=>[48,56]],
        'mobile_preview_width'=>['type'=>'integer','enum'=>[0,640,768,1024],'description'=>'Maximum lazy gallery preview width on phones. Zero keeps automatic selection.'],
        'homepage_photo_link'=>$enum(['image','story']),
        'thumbnail_crop'=>$bool,'monthly_folders'=>$bool,
        'home_files'=>$files,'series_files'=>$files,
        'heights'=>['type'=>'array','maxItems'=>20,'description'=>'Complete list of SmartBeaver heights for future uploads. Does not remove existing files.',
            'items'=>['type'=>'object','properties'=>['height'=>$number(64,8192),'enabled'=>$bool],
                'required'=>['height','enabled'],'additionalProperties'=>false]],
    ];
    foreach(['async','inline','defer','except'] as $name)$out['render_'.$name]=[
        'type'=>'string','maxLength'=>9800,'description'=>'Comma-separated WordPress resource handles. Empty clears the list. Protected handles remain protected.'];
    foreach(['thumbnail','medium','large'] as $key){
        $out[$key.'_active']=$bool;
        foreach(['w','h'] as $axis)$out[$key.'_'.$axis]=$number(0,32768);
    }
    return $out;
}
function sb_mcp_optimization_tools(){
    $post=['post_id'=>['type'=>'integer','minimum'=>0,'description'=>'Omit or use 0 for site options. Use a public post or page ID for local overrides only.']];
    $schema=static fn($props,$required)=>['type'=>'object','properties'=>$props,'required'=>$required,'additionalProperties'=>false];
    $read='Read global SmartBeaver optimization settings, font choices, image delivery and cache status. With post_id read only local overrides. Use the returned revision for the same target.';
    $props=sb_opt_mcp_schema();
    foreach(sb_opt_mcp_schema(true) as $k=>$spec){
        if(isset($props[$k]['enum']))$spec['enum']=array_values(array_unique(array_merge($props[$k]['enum'],$spec['enum'])));
        $props[$k]=$spec;
    }
    $edit=$post+['changes'=>$schema($props,[]),'revision'=>['type'=>'string','pattern'=>'^[a-f0-9]{64}$']];
    $help=' Partial changes only. With post_id only lazy_images, lazy_galleries, lazy_videos, render_mode, and for SmartBeaver series series_files are allowed. Use inherit to clear overrides.';
    $tools=[
        'get-optimization'=>['Read SmartBeaver optimization',$read,$schema($post,[]),__NAMESPACE__.'\sb_opt_mcp_read',false],
        'preview-optimization'=>['Preview SmartBeaver optimization','Validate without saving.'.$help,$schema($edit,['changes','revision']),__NAMESPACE__.'\sb_opt_mcp_preview',false],
    ];
    if(sb_mcp_mode()==='write'){
        $edit['confirm']=['type'=>'boolean','enum'=>[true],'description'=>'Only after approval of these exact changes.'];
        $tools['update-optimization']=['Update SmartBeaver optimization','Use get-optimization first. Save approved settings only.'.$help,
            $schema($edit,['changes','revision','confirm']),__NAMESPACE__.'\sb_opt_mcp_update',true];
    }
    return $tools;
}

function sb_opt_mcp_invalid($message){
    return new \WP_Error('smartbeaver_ps_optimization_invalid',$message,['status'=>400]);
}
function sb_opt_mcp_read($args){
    $id=$args['post_id']??0;
    if(!is_int($id)||$id<0)return sb_opt_mcp_invalid('Invalid post ID.');
    $settings=[];$extra=[];
    if($id){
        $post=get_post($id);
        if(!$post||!in_array($post->post_type,['post','page'],true)||$post->post_status!=='publish'
            ||$post->post_password!==''||!is_post_publicly_viewable($post)
            ||(sb_mcp_admin_eligible(wp_get_current_user())&&!current_user_can('edit_post',$id))){
            return sb_opt_mcp_invalid('Select an accessible public page or post without a password.');
        }
        foreach(sb_lazy_modes() as $k=>$modes)$settings['lazy_'.$k]=get_post_meta($id,'_smartbeaver_sb_lazy_'.$k,true)?:'inherit';
        $settings['render_mode']=get_post_meta($id,'_smartbeaver_sb_render_mode',true)?:'inherit';
        $role=role($id);
        if(is_string($role)&&str_starts_with($role,'series-')&&(int)(pages()[$role]??0)===$id)$settings['series_files']=sb_page_config($id)['grid_files']??'inherit';
        $extra['effective_lazy']=sb_lazy_values($id);
        $extra['global_render_scope']=sb_render_options()['scope'];
    }else{
        require_once __DIR__.'/optimization.php';
        foreach(sb_lazy_values() as $k=>$v)$settings['lazy_'.$k]=$v;
        $render=sb_render_options();
        foreach(SB_RENDER_DEFAULTS as $k=>$v)$settings['render_'.$k]=$render[$k];
        $mobile=sb_mobile_settings();
        $grid=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
        $settings+=[
            'webp_quality'=>(int)get_option('smartbeaver_ps_webp_quality',82),
            'mobile_menu_size'=>(int)$mobile['tap_size'],'homepage_photo_link'=>$mobile['photo_link'],
            'mobile_preview_width'=>(int)$mobile['preview_width'],'mobile_viewer_size'=>(int)$mobile['viewer_size'],
            'thumbnail_crop'=>(bool)get_option('thumbnail_crop'),
            'monthly_folders'=>(bool)get_option('uploads_use_yearmonth_folders'),
            'home_files'=>$grid['grid_home_files'],'series_files'=>$grid['grid_files'],'heights'=>[],
        ];
        foreach(sb_heights() as $height=>$enabled)$settings['heights'][]=['height'=>(int)$height,'enabled'=>(bool)$enabled];
        foreach(sb_core() as $k=>$s){
            $settings[$k.'_active']=(bool)$s['active'];
            foreach(['w','h'] as $axis)$settings[$k.'_'.$axis]=(int)$s[$axis];
        }
        $extra['fonts']=array_map(static fn($font)=>$font[0],sb_render_fonts());
        $extra['image_sizes']=array_keys((wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes()));
        $extra['wp_super_cache_available']=function_exists('wp_cache_clear_cache');
    }
    return ['post_id'=>$id,'settings'=>$settings,'revision'=>hash('sha256',serialize([get_current_blog_id(),$id,$settings])),
        'can_write'=>sb_mcp_permission(true)]+$extra;
}

function sb_opt_mcp_plan($args){
    $state=sb_opt_mcp_read($args);
    if(is_wp_error($state))return $state;
    if(($args['revision']??'')!==$state['revision'])return new \WP_Error('smartbeaver_ps_mcp_stale','Read the current settings for this target first.',['status'=>409]);
    $id=$state['post_id'];$before=$state['settings'];$input=$args['changes']??null;
    if(!$input||!is_array($input)||array_diff_key($input,$before))return sb_opt_mcp_invalid('Select valid settings for this target.');
    $schema=sb_opt_mcp_schema((bool)$id);
    foreach($input as $k=>$v){
        $type=$schema[$k]['type'];
        if(($type==='boolean'&&!is_bool($v))||($type==='integer'&&!is_int($v))||($type==='string'&&!is_string($v))||
            ($type==='array'&&!is_array($v))||is_wp_error(rest_validate_value_from_schema($v,$schema[$k],$k))){
            return sb_opt_mcp_invalid('Invalid value for '.$k);
        }
    }
    $next=$input+$before;
    if(isset($input['heights'])){
        $list=[];
        foreach($input['heights'] as $item){
            if(!is_array($item)||!is_int($item['height']??null)||!is_bool($item['enabled']??null)||isset($list[$item['height']]))
                return sb_opt_mcp_invalid('Each height must be unique and have an enabled flag.');
            $list[$item['height']]=['height'=>$item['height'],'enabled'=>$item['enabled']];
        }
        ksort($list,SORT_NUMERIC);$next['heights']=array_values($list);
    }
    foreach(['series_files','home_files'] as $key){
        if(!isset($input[$key])||$input[$key]===$before[$key])continue;
        $value=$input[$key];
        if($id&&$value==='inherit')continue;
        $list=explode(',',$value);
        if(!preg_match('/^[a-zA-Z0-9_-]+(?:,[a-zA-Z0-9_-]+)*$/D',$value)||array_intersect(['full','inherit'],$list)
           ||count($list)!==count(array_unique($list))||(count($list)>1&&array_intersect(['thumbnail','auto'],$list))){
            return sb_opt_mcp_invalid('Invalid delivery size selection.');
        }
        $available=array_merge(['auto','thumbnail','medium','large','medium_large'],array_keys((wp_get_registered_image_subsizes()+sb_variants()+sb_preview_sizes())),explode(',',$before[$key]));
        if(isset($input['heights']))foreach($input['heights'] as $item)if($item['enabled'])$available[]='smartbeaver-height-'.$item['height'];
        $missing=array_diff($list,$available);
        if($missing){
            // Existing galleries may still offer historical media sizes.
            $keys=$id?[role($id)]:($key==='home_files'?['home']:series_keys());
            foreach($keys as $gallery)foreach(gallery_ids($gallery) as $photo){
                $missing=array_diff($missing,sb_admin_variants($photo));
                if(!$missing)break 2;
            }
            if($missing)return sb_opt_mcp_invalid('Unknown image size. Read image_sizes before changing delivery.');
        }
    }
    if(!$id){
        $render=[];
        foreach(SB_RENDER_DEFAULTS as $k=>$v)$render[$k]=$next['render_'.$k];
        if(preg_grep('/^render_/',array_keys($input))){
            $render=sb_render_validate($render);
            if(!$render)return sb_opt_mcp_invalid('Check font, handles and conflicts between async and inline CSS.');
            foreach($render as $k=>$v)$next['render_'.$k]=$v;
        }
        foreach(['thumbnail','medium','large'] as $key){
            if($next[$key.'_active']&&!$next[$key.'_w']&&!$next[$key.'_h'])return sb_opt_mcp_invalid('Enabled image sizes need a width or height.');
        }
    }
    $delta=[];
    foreach($before as $k=>$old)if($next[$k]!==$old)$delta[$k]=['before'=>$old,'after'=>$next[$k]];
    return ['state'=>$state,'next'=>$next,'changes'=>$delta];
}
function sb_opt_mcp_preview($args){
    $plan=sb_opt_mcp_plan($args);
    if(is_wp_error($plan))return $plan;
    return ['saved'=>false,'post_id'=>$plan['state']['post_id'],'revision'=>$plan['state']['revision'],'changes'=>$plan['changes']];
}

function sb_opt_mcp_updates($plan){
    $id=$plan['state']['post_id'];$next=$plan['next'];$changed=$plan['changes'];$updates=[];
    foreach(sb_lazy_modes() as $key=>$modes){
        if(!isset($changed['lazy_'.$key]))continue;
        $mode=$next['lazy_'.$key];
        if($id)$updates['_smartbeaver_sb_lazy_'.$key]=$mode==='inherit'?null:$mode;
        else{
            $updates['smartbeaver_ps_lazy_loading']??=sb_lazy_values();
            $updates['smartbeaver_ps_lazy_loading'][$key]=$mode;
        }
    }
    if($id){
        if(isset($changed['render_mode']))$updates['_smartbeaver_sb_render_mode']=$next['render_mode']==='inherit'?null:$next['render_mode'];
        if(isset($changed['series_files'])){
            $custom=(array)get_post_meta($id,'_smartbeaver_ps_grid_space',true);
            if($next['series_files']==='inherit')unset($custom['grid_files']);
            else $custom['grid_files']=$next['series_files'];
            $updates['_smartbeaver_ps_grid_space']=$custom?:null;
        }
        return $updates;
    }
    foreach(SB_RENDER_DEFAULTS as $k=>$default){
        if(!isset($changed['render_'.$k]))continue;
        $updates['smartbeaver_ps_render_previous']??=sb_render_options();
        $updates[SB_RENDER_KEY]??=$updates['smartbeaver_ps_render_previous'];
        $updates[SB_RENDER_KEY][$k]=$next['render_'.$k];
    }
    foreach(['mobile_menu_size'=>'tap_size','homepage_photo_link'=>'photo_link','mobile_preview_width'=>'preview_width','mobile_viewer_size'=>'viewer_size'] as $field=>$key){
        if(!isset($changed[$field]))continue;
        $updates['smartbeaver_ps_mobile']??=sb_mobile_settings();
        $updates['smartbeaver_ps_mobile'][$key]=$next[$field];
    }
    foreach(['home_files'=>'grid_home_files','series_files'=>'grid_files'] as $name=>$key){
        if(isset($changed[$name])){
            $updates['smartbeaver_ps_grid']??=get_option('smartbeaver_ps_grid',[]);
            $updates['smartbeaver_ps_grid'][$key]=$next[$name];
        }
    }
    foreach(['webp_quality'=>'smartbeaver_ps_webp_quality','thumbnail_crop'=>'thumbnail_crop','monthly_folders'=>'uploads_use_yearmonth_folders'] as $name=>$opt){
        if(isset($changed[$name]))$updates[$opt]=(int)$next[$name];
    }
    if(isset($changed['heights'])){
        $sizes=[];
        foreach($next['heights'] as $item)$sizes[$item['height']]=$item['enabled'];
        $retired=(array)get_option('smartbeaver_ps_retired',[]);
        foreach(sb_heights() as $old=>$state)if(!isset($sizes[$old]))$retired[$old]=false;
        $updates['smartbeaver_ps_retired']=$retired;
        $updates['smartbeaver_ps_heights']=$sizes;
    }
    foreach(['thumbnail','medium','large'] as $key){
        if(!isset($changed[$key.'_active'])&&!isset($changed[$key.'_w'])&&!isset($changed[$key.'_h']))continue;
        $updates['smartbeaver_ps_last_sizes']??=(array)get_option('smartbeaver_ps_last_sizes',[]);
        if(!is_array($updates['smartbeaver_ps_last_sizes'][$key]??null))$updates['smartbeaver_ps_last_sizes'][$key]=[];
        foreach(['w','h'] as $axis){
            $size=$next[$key.'_'.$axis];
            $updates['smartbeaver_ps_last_sizes'][$key][$axis]=$size;
            $updates[$key.'_size_'.$axis]=$next[$key.'_active']?$size:0;
        }
    }
    return $updates;
}
function sb_opt_mcp_update($args){
    $plan=sb_opt_mcp_plan($args);
    if(is_wp_error($plan))return $plan;
    $state=$plan['state'];$id=$state['post_id'];
    if(!$plan['changes'])return ['changed'=>[],'revision'=>$state['revision'],'post_id'=>$id];
    $updates=sb_opt_mcp_updates($plan);
    $read=static function($key)use($id){
        if(!$id)return get_option($key,null);
        return metadata_exists('post',$id,$key)?get_post_meta($id,$key,true):null;
    };
    $save=static function($key,$value)use($id){
        if($id)return $value===null?delete_post_meta($id,$key):update_post_meta($id,$key,wp_slash($value));
        return $value===null?delete_option($key):update_option($key,$value);
    };
    $same=static fn($a,$b)=>$a===$b||(is_scalar($a)&&is_scalar($b)&&(string)$a===(string)$b);
    $restore=[];
    try{
        foreach($updates as $key=>$value){
            $old=$read($key);
            if($same($old,$value))continue;
            $restore[$key]=$old;
            $save($key,$value);
            if(!$same($read($key),$value))throw new \RuntimeException('Save failed.');
        }
        $after=sb_opt_mcp_read($args);
        if(is_wp_error($after))throw new \RuntimeException('Cannot verify.');
        foreach($plan['changes'] as $k=>$change)if($after['settings'][$k]!==$change['after'])throw new \RuntimeException('Cannot verify.');
    }catch(\Throwable $error){
        foreach(array_reverse($restore,true) as $key=>$old){
            if($same($read($key),$updates[$key]))$save($key,$old);
        }
        sb_clear_cache();
        return new \WP_Error('smartbeaver_ps_mcp_save','Could not save all settings. Read the current state before retrying.',['status'=>500]);
    }
    if($id)clean_post_cache($id);
    sb_clear_cache();
    return ['changed'=>array_keys($plan['changes']),'revision'=>$after['revision'],'post_id'=>$id];
}
