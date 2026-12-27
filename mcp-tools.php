<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_mcp_fields_map(){
    return [
        'site_title'=>['blogname',null,['type'=>'string','minLength'=>1,'maxLength'=>180]],
        'tagline'=>['blogdescription',null,['type'=>'string','maxLength'=>240]],
        'comments_closed'=>['smartbeaver_ps_discussion_closed',null,['type'=>'boolean']],
        'start_view'=>['smartbeaver_ps_buttons','start',['type'=>'string','enum'=>['clean','shuffle']]],
        'desktop_layout'=>['smartbeaver_ps_grid','grid_home_style',['type'=>'string','enum'=>['table','offset','line','exhibition','pairs']]],
        'phone_layout'=>['smartbeaver_ps_grid','grid_home_phone',['type'=>'string','enum'=>['auto','table','offset']]],
        'tablet_layout'=>['smartbeaver_ps_grid','grid_home_tablet',['type'=>'string','enum'=>['auto','table','offset']]],
        'menu_style'=>['smartbeaver_ps_links','menu_style',['type'=>'string','enum'=>['auto','custom']]],
        'menu_labels'=>['smartbeaver_ps_links','menu_wrap',['type'=>'string','enum'=>['plain','brackets']]],
        'menu_alignment'=>['smartbeaver_ps_links','menu_align',['type'=>'string','enum'=>['center','right']]],
        'mobile_menu_size'=>['smartbeaver_ps_mobile','tap_size',['type'=>'integer','enum'=>[44,48,56]]],
        'mobile_viewer_size'=>['smartbeaver_ps_mobile','viewer_size',['type'=>'integer','enum'=>[48,56]]],
        'mobile_preview_width'=>['smartbeaver_ps_mobile','preview_width',['type'=>'integer','enum'=>[0,640,768,1024]]],
        'homepage_photo_link'=>['smartbeaver_ps_mobile','photo_link',['type'=>'string','enum'=>['image','story']]],
    ];
}

function sb_mcp_tools(){
    $object=static fn($props=[],$required=[])=>['type'=>'object','properties'=>$props,'required'=>$required,'additionalProperties'=>false];
    $confirm=['type'=>'boolean','enum'=>[true],'description'=>'Set to true after the user approves this specific write.'];
    $revision=['type'=>'string','pattern'=>'^[a-f0-9]{64}$','description'=>'Revision returned by the corresponding read tool.'];
    $key=['type'=>'string','pattern'=>'^(home|series-[1-9][0-9]*)$'];
    $fields=array_map(static fn($field)=>$field[2],sb_mcp_fields_map());
    $tools=[
        'get-settings'=>['Read SmartBeaver settings','Read site identity, design, social profiles, image sizes and integration status. Keys and private configuration are excluded.',
            $object(),__NAMESPACE__.'\\sb_mcp_get_settings',false],
        'list-galleries'=>['List public SmartBeaver galleries','List published homepage and series galleries with their page URLs and assigned photo counts.',
            $object(['offset'=>['type'=>'integer','minimum'=>0,'maximum'=>10000],'limit'=>['type'=>'integer','minimum'=>1,'maximum'=>50]]),__NAMESPACE__.'\\sb_mcp_list_galleries',false],
        'get-gallery'=>['Read a SmartBeaver gallery','Read the assigned photo IDs in display order. Get a fresh revision before editing this gallery.',
            $object(['gallery'=>$key],['gallery']),__NAMESPACE__.'\\sb_mcp_get_gallery',false],
    ];
    $tools+=sb_mcp_optimization_tools();
    if(sb_mcp_mode()!=='write')return $tools;
    return $tools+[
        'update-settings'=>['Update selected SmartBeaver settings','Change selected design, mobile, site identity or discussion settings. Include only fields the user approved.',
            $object(['changes'=>$object($fields),'revision'=>$revision,'confirm'=>$confirm],['changes','revision','confirm']),__NAMESPACE__.'\\sb_mcp_update_settings',true],
        'set-gallery-photos'=>['Set the photos in a public gallery','Replace the photo selection with the given already-uploaded public image IDs, in order. Other blocks, pages and media files are preserved.',
            $object(['gallery'=>$key,'revision'=>$revision,'photos'=>['type'=>'array','items'=>['type'=>'integer','minimum'=>1],'maxItems'=>300],'confirm'=>$confirm],
                ['gallery','revision','photos','confirm']),__NAMESPACE__.'\\sb_mcp_set_gallery',true],
        'set-social-profile'=>['Set a social profile','Save an HTTPS profile URL and its placements. Use an empty URL to remove that one profile.',
            $object([
                'platform'=>['type'=>'string','enum'=>array_keys(sb_social_platforms())],
                'url'=>['type'=>'string','maxLength'=>1000],
                'placements'=>['type'=>'array','items'=>['type'=>'string','enum'=>array_keys(sb_social_placements())],'maxItems'=>3],
                'confirm'=>$confirm,
            ],['platform','url','placements','confirm']),__NAMESPACE__.'\\sb_mcp_set_social',true],
        'apply-image-preset'=>['Apply recommended image sizes','Set WordPress image sizes for future uploads to SmartBeaver’s mobile or detail preset. Read the current media revision first.',
            $object(['preset'=>['type'=>'string','enum'=>['mobile','detail']],'revision'=>$revision,'confirm'=>$confirm],['preset','revision','confirm']),
            __NAMESPACE__.'\\sb_mcp_apply_media',true],
    ];
}

function sb_mcp_setting_values(){
    $groups=[
        'smartbeaver_ps_buttons'=>sb_buttons(),
        'smartbeaver_ps_grid'=>get_option('smartbeaver_ps_grid',[])+sb_grid_defaults(),
        'smartbeaver_ps_links'=>get_option('smartbeaver_ps_links',[])+sb_links_default(),
        'smartbeaver_ps_mobile'=>sb_mobile_settings(),
    ];
    $result=[];
    foreach(sb_mcp_fields_map() as $field=>[$option,$key,$schema]){
        $value=$key===null?get_option($option):($groups[$option][$key]??null);
        $result[$field]=match($schema['type']){
            'boolean'=>(bool)$value,
            'integer'=>(int)$value,
            default=>(string)$value,
        };
    }
    return $result;
}

function sb_mcp_get_settings(){
    require_once __DIR__.'/optimization.php';
    $settings=sb_mcp_setting_values();
    return [
        'settings'=>$settings,
        'revision'=>hash('sha256',serialize($settings)),
        'media'=>['sizes'=>sb_core(),'revision'=>sb_core_rev()],
        'social_profiles'=>get_option('smartbeaver_ps_social_profiles',[]),
        'services'=>[
            'tracking_provider'=>get_option('smartbeaver_ps_tracking',[])['provider']??'',
            'turnstile_active'=>(bool)sb_turnstile_settings()['enabled'],
            'page_cache_plugin'=>function_exists('wp_cache_clear_cache'),
        ],
    ];
}

function sb_mcp_update_settings($input){
    $before=sb_mcp_setting_values();
    if($input['revision']!==hash('sha256',serialize($before)))return new \WP_Error('smartbeaver_ps_mcp_stale','The settings changed. Read them again before writing.');
    $changes=$input['changes'];
    if(!$changes)return new \WP_Error('smartbeaver_ps_mcp_empty','Provide at least one setting to change.');
    $map=sb_mcp_fields_map();
    $updates=[];
    foreach($changes as $field=>$value){
        if(!isset($map[$field]))return new \WP_Error('smartbeaver_ps_mcp_setting','Unknown SmartBeaver setting.');
        [$option,$key,$schema]=$map[$field];
        if($value===$before[$field])continue;
        if(in_array($field,['site_title','tagline'],true))$value=sanitize_text_field($value);
        if($field==='site_title'&&$value==='')return new \WP_Error('smartbeaver_ps_mcp_title','The site title cannot be empty.');
        $changes[$field]=$value;
        if($key===null){
            $updates[$option]=$schema['type']==='boolean'?(int)$value:$value;
        }else{
            $updates[$option]??=get_option($option,[]);
            $updates[$option][$key]=$value;
        }
    }
    // The legacy API exposes the opening view and free layout separately.
    // Reconcile explicit changes with a custom selection without adding a switch.
    if(isset($changes['desktop_layout'])||isset($changes['start_view'])){
        $grid=$updates['smartbeaver_ps_grid']??get_option('smartbeaver_ps_grid',[]);
        if(isset($grid['grid_home_primary'])&&
            (($changes['desktop_layout']??$before['desktop_layout'])!==$before['desktop_layout']||($changes['start_view']??$before['start_view'])!==$before['start_view'])){
            [$wasFirst,$second]=sb_home_views($grid);
            $style=$grid['grid_home_style'];
            $first=($changes['start_view']??$before['start_view'])==='clean'?'clean':$style;
            if($second!=='none'&&$first==='clean')$second=$style;
            elseif($first===$second)$second=$wasFirst;
            $updates['smartbeaver_ps_grid']=sb_home_layout_settings($grid,$first,$second);
        }
    }
    foreach($updates as $option=>$value)update_option($option,$value);
    if($updates)sb_clear_cache();
    $after=sb_mcp_setting_values();
    foreach($changes as $field=>$value)if($after[$field]!==$value)return new \WP_Error('smartbeaver_ps_mcp_save','One or more settings could not be saved.');
    return ['changed'=>array_keys(array_diff_assoc($after,$before)),'revision'=>hash('sha256',serialize($after))];
}

function sb_mcp_public_gallery($key){
    $id=(int)(pages()[$key]??0);
    $post=$id?get_post($id):null;
    return $post&&($key==='home'||str_starts_with($key,'series-'))&&$post->post_status==='publish'
        &&$post->post_password===''&&is_post_publicly_viewable($post)?$post:null;
}

function sb_mcp_list_galleries($input){
    $offset=$input['offset']??0;
    $limit=$input['limit']??25;
    $public=[];
    foreach(array_merge(['home'],series_keys()) as $key){
        if($post=sb_mcp_public_gallery($key)){
            $public[]=['gallery'=>$key,'title'=>get_the_title($post),'url'=>get_permalink($post),'photo_count'=>count(gallery_ids($key))];
        }
    }
    return ['galleries'=>array_slice($public,$offset,$limit),'total'=>count($public)];
}

function sb_mcp_get_gallery($input){
    $key=$input['gallery'];
    if(!sb_mcp_public_gallery($key))return new \WP_Error('smartbeaver_ps_mcp_gallery','The gallery is unavailable or not public.');
    $snapshot=sb_gallery_snapshot();
    return ['gallery'=>$key,'photo_ids'=>$snapshot[$key],'revision'=>sb_gallery_revision($snapshot)];
}

function sb_mcp_set_gallery($input){
    $key=$input['gallery'];
    if(!sb_mcp_public_gallery($key))return new \WP_Error('smartbeaver_ps_mcp_gallery','The gallery is unavailable or not public.');
    $ids=array_values(array_unique($input['photos']));
    sb_prime_photos($ids);
    foreach($ids as $id){
        $file=get_post($id);
        $parent=$file&&$file->post_parent?get_post($file->post_parent):null;
        if(!$file||$file->post_password!==''||!wp_attachment_is_image($id)||!current_user_can('read_post',$id)
            ||($file->post_parent&&(!$parent||$parent->post_status!=='publish'||$parent->post_password!==''||!is_post_publicly_viewable($parent)))){
            return new \WP_Error('smartbeaver_ps_mcp_photo','Use only existing public images.');
        }
    }
    $selection=sb_gallery_changes([$key=>implode(',',$ids)],[],$input['revision']);
    if(is_wp_error($selection))return $selection;
    if(!save_galleries($selection))return new \WP_Error('smartbeaver_ps_mcp_save','Could not save gallery photos.');
    return sb_mcp_get_gallery(['gallery'=>$key]);
}

function sb_mcp_set_social($input){
    $key=$input['platform'];
    $validated=sb_social_input([$key=>$input]);
    if(is_wp_error($validated))return $validated;
    $profiles=get_option('smartbeaver_ps_social_profiles',[]);
    if(isset($validated[$key]))$profiles[$key]=$validated[$key];
    else unset($profiles[$key]);
    if(update_option('smartbeaver_ps_social_profiles',$profiles,false))sb_clear_cache();
    return get_option('smartbeaver_ps_social_profiles',[])===$profiles
        ?['platform'=>$key,'configured'=>isset($profiles[$key])]
        :new \WP_Error('smartbeaver_ps_mcp_save','Could not save the social profile.');
}

function sb_mcp_apply_media($input){
    require_once __DIR__.'/optimization.php';
    $result=sb_apply_core_preset($input['preset'],$input['revision']);
    return is_wp_error($result)?$result:['sizes'=>sb_core(),'revision'=>sb_core_rev()];
}
