<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

require_once __DIR__.'/classic-navigation.php';
require_once __DIR__.'/block-navigation.php';

add_action('admin_enqueue_scripts',static function(){
    $handle=BASE.'-navigation';
    if(wp_script_is($handle,'enqueued'))wp_localize_script($handle,'smartBeaverMenuIcons',sb_menu_icons());
});

// Keep the editor independent of the active theme's markup and screen options.
function sb_tree_url(string $url): bool {
    if($url===''||strlen($url)>4096||preg_match('/[\x00-\x20\x7f<>"\\\\]/',$url))return false;
    if(in_array($url[0],['/','#','?'],true))return !str_starts_with($url,'//');
    if(preg_match('~^https?://~i',$url))return (bool)wp_parse_url($url,PHP_URL_HOST);
    return (bool)preg_match('~^(mailto|tel):[^?]+~i',$url);
}

function sb_tree_invalid(){
    return new \WP_Error('smartbeaver_sb_tree_invalid',sb_i('Die Menüstruktur ist unvollständig oder ungültig. Bitte neu laden.','The menu structure is incomplete or invalid. Please reload.',__('The menu structure is incomplete or invalid. Please reload.','smartbeaver')));
}

// A parent must be an ancestor of the previous row. This also excludes cycles
// and interleaving branches. Never infer a deletion from a missing row.
function sb_tree_validate(array $data){
    $rows=$data['items']??null;
    $remove=$data['remove']??null;
    if(!is_array($rows)||!is_array($remove)||count($rows)+count($remove)>3000||
        array_values($rows)!==$rows||array_values($remove)!==$remove||
        !is_string($data['revision']??null)||!is_string($data['name']??'')||
        !is_bool($data['assignMain']??false))return sb_tree_invalid();
    $seen=[];
    $path=[''];
    foreach($rows as $item){
        if(!is_array($item))return sb_tree_invalid();
        foreach(['key','parent','kind','label','url'] as $field)if(!is_string($item[$field]??null))return sb_tree_invalid();
        $key=$item['key'];
        $level=array_search($item['parent'],$path,true);
        if(!preg_match('/^[bcn][0-9]{1,20}$/D',$key)||isset($seen[$key])||$level===false||
            !in_array($item['kind'],['post','group','custom','other'],true)||
            !is_int($item['objectId']??null)||$item['objectId']<0||
            !is_bool($item['blank']??null)||!is_bool($item['hidden']??null))return sb_tree_invalid();
        if($level>=32)return new \WP_Error('smartbeaver_sb_tree_depth',sb_i('Bitte verwende höchstens 32 Ebenen.','Use up to 32 levels.',__('Use up to 32 levels.','smartbeaver')));
        $path=array_slice($path,0,$level+1);
        $path[]=$key;
        $seen[$key]=true;
    }
    foreach($remove as $key){
        if(!is_string($key)||!preg_match('/^[bc][0-9]{1,20}$/D',$key)||isset($seen[$key]))return sb_tree_invalid();
        $seen[$key]=true;
    }
    return true;
}

function sb_tree_catalog(){
    $primary=sb_primary_menu_id();
    $extra=sb_additional_menu_id();
    $menus=[];
    foreach(wp_get_nav_menus() as $menu){
        $id=(int)$menu->term_id;
        $menus[]=['id'=>$id,'name'=>wp_specialchars_decode($menu->name,ENT_QUOTES),'source'=>'classic',
            'main'=>$primary===$id,'extra'=>$extra===$id];
    }
    $types=['publish','private','draft','pending','future'];
    foreach(get_posts(['post_type'=>'wp_navigation','post_status'=>$types,'numberposts'=>-1,'orderby'=>'title','order'=>'ASC','no_found_rows'=>true]) as $menu){
        if(!current_user_can('edit_post',$menu->ID))continue;
        $status=get_post_status_object($menu->post_status);
        $name=$menu->post_title?:'Navigation #'.$menu->ID;
        if($menu->post_status!=='publish'&&$status)$name.=' · '.$status->label;
        $menus[]=['id'=>$menu->ID,'name'=>$name,'source'=>'block'];
    }
    // Imported sites often contain several menus all named “Navigation”.
    // Show an example and the native ID without changing their saved names.
    $counts=array_count_values(array_column($menus,'name'));
    foreach($menus as &$item){
        if($counts[$item['name']]<2)continue;
        $examples=[];
        if($item['source']==='block'){
            foreach(parse_blocks(get_post_field('post_content',$item['id'],'raw')) as $block){
                $label=$block['attrs']['label']??'';
                if(is_string($label)&&trim($label)!=='')$examples[]=wp_strip_all_tags($label);
                if(count($examples)>=2)break;
            }
        }
        $item['name'].=' #'.$item['id'].($examples?' · '.wp_html_excerpt(implode(', ',$examples),48,'…'):'');
    }
    unset($item);
    return $menus;
}

function sb_tree_search($term){
    $types=array_filter(get_post_types(['show_in_nav_menus'=>true],'objects'),'is_post_type_viewable');
    if(!$types)return [];
    $query=new \WP_Query(['post_type'=>array_keys($types),'post_status'=>['publish','draft','pending','future','private'],
        's'=>$term,'search_columns'=>['post_title'],'posts_per_page'=>40,'orderby'=>'title','order'=>'ASC',
        'no_found_rows'=>true,'ignore_sticky_posts'=>true,'update_post_term_cache'=>false,'perm'=>'readable']);
    $rows=[];
    foreach($query->posts as $post){
        $type=$types[$post->post_type]??null;
        if(!$type||!current_user_can('read_post',$post->ID))continue;
        if($post->post_status!=='publish'&&!current_user_can('edit_post',$post->ID))continue;
        $rows[]=['objectId'=>$post->ID,'label'=>$post->post_title?:'#'.$post->ID,
            'url'=>get_permalink($post)?:'','typeLabel'=>$type->labels->singular_name,
            'status'=>$post->post_status==='publish'?'':get_post_status_object($post->post_status)->label];
    }
    return $rows;
}

// The starter menu stays untouched. First save creates a normal WordPress
// menu, with the same linked objects, including per-link targets.
function sb_tree_seed($state){
    if(is_wp_error($state))return $state;
    $rows=sb_default_menu_entries();
    $state['seedRevision']=hash('sha256',serialize([$rows,nav_layout(),get_option('smartbeaver_ps_menu_names',[])]));
    $state['name']=sb_i('SmartBeaver Hauptmenü','SmartBeaver Main Menu',__('SmartBeaver Main Menu','smartbeaver'));
    $index=1;
    for($i=2;wp_get_nav_menu_object($state['name']);$i++)$state['name']=sb_i('SmartBeaver Hauptmenü','SmartBeaver Main Menu',__('SmartBeaver Main Menu','smartbeaver')).' '.$i;
    $group='';
    foreach($rows as $args){
        $key='n'.$index++;
        $id=(int)($args['menu-item-object-id']??0);
        $post=$id?get_post($id):null;
        $state['items'][]=['key'=>$key,'parent'=>empty($args['menu-item-parent-id'])?'':$group,
            'kind'=>$id?'post':'group','objectId'=>$id,'label'=>($args['menu-item-title']??'')?:(($post->post_title??'')?:'#'.$id),
            'typeLabel'=>$post?get_post_type_object($post->post_type)->labels->singular_name:sb_i('Gruppe','Group',__('Group','smartbeaver')),
            'url'=>$post?(get_permalink($id)?:''):'#','blank'=>($args['menu-item-target']??'')==='_blank','hidden'=>false,'visual'=>''];
        if(!$id)$group=$key;
    }
    return $state;
}

function sb_tree_read($source,$id){
    if($source==='block')return sb_block_read($id);
    $menu=sb_classic_read($id);
    return $source==='starter'?sb_tree_seed($menu):$menu;
}

function sb_tree_write($source,$id,$data){
    $valid=sb_tree_validate($data);
    if(is_wp_error($valid))return $valid;
    $state=sb_tree_read($source,$id);
    if(is_wp_error($state))return $state;
    if($data['revision']!==$state['revision']||($source==='starter'&&($data['seedRevision']??'')!==$state['seedRevision'])){
        return new \WP_Error('smartbeaver_sb_tree_conflict',sb_i('Dieses Menü wurde inzwischen geändert. Lade die aktuelle Fassung, bevor du speicherst.','This menu changed elsewhere. Load the latest version before saving.',__('This menu changed elsewhere. Load the latest version before saving.','smartbeaver')));
    }
    if(!$id){
        $name=trim($data['name']??'');
        if($name===''||$name!==sanitize_text_field($name)||strlen($name)>640||!$data['items']){
            return new \WP_Error('smartbeaver_sb_tree_name',sb_i('Gib dem Menü einen Namen und füge mindestens einen Eintrag hinzu.','Name the menu and add at least one entry.',__('Name the menu and add at least one entry.','smartbeaver')));
        }
    }
    $prior=array_column($state['items'],null,'key');
    foreach($data['items'] as $item){
        $old=$prior[$item['key']]??null;
        $label=$item['label'];
        if((!$id||$label!==($old['label']??null))&&(trim($label)===''||$label!==wp_strip_all_tags($label,true)||strlen($label)>2048)){
            return new \WP_Error('smartbeaver_sb_tree_label',sb_i('Jeder Eintrag braucht einen Namen ohne HTML.','Give each item a plain text label.',__('Give each item a plain text label.','smartbeaver')));
        }
        if($item['kind']==='custom'&&(!$id||$item['url']!==($old['url']??null))&&!sb_tree_url($item['url'])){
            return new \WP_Error('smartbeaver_sb_tree_link',sb_i('Prüfe die Linkadresse. Erlaubt sind Webadressen, /Pfade, #Anker, ?Parameter, mailto: und tel:.','Check the URL. Use a web address, /path, #anchor, ?query, mailto: or tel:.',__('Check the URL. Use a web address, /path, #anchor, ?query, mailto: or tel:.','smartbeaver')));
        }
    }
    if($source==='starter')$data['assignMain']=true;
    return $source==='block'?sb_block_save($id,$data):sb_classic_save($id,$data);
}

add_action('wp_ajax_smartbeaver_sb_tree',static function(){
    if(!current_user_can('manage_options')||!current_user_can('edit_theme_options'))wp_send_json_error(null,403);
    check_ajax_referer('smartbeaver_sb_tree','nonce');
    $op=sb_post_text($_POST,'op');
    if($op==='search')wp_send_json_success(sb_tree_search(sb_post_text($_POST,'q')));
    if($op==='catalog')wp_send_json_success(['menus'=>sb_tree_catalog(),'overview'=>sb_menu_overview()]);
    $source=sb_post_text($_POST,'source');
    $raw=sb_post_text($_POST,'id');
    $id=(int)$raw;
    if(!in_array($source,['classic','block','starter'],true)||$id<0||(string)$id!==$raw||
        ($source==='starter'&&($id||sb_primary_menu_id())))wp_send_json_error(sb_tree_invalid()->get_error_message(),409);
    if($op==='load')$menu=sb_tree_read($source,$id);
    elseif($op==='save'){
        $data=isset($_POST['tree'])&&is_string($_POST['tree'])?json_decode((filter_var(wp_unslash($_POST['tree']),FILTER_CALLBACK,['options'=>__NAMESPACE__.'\\sb_transport_text'])?:''),true):null;
        if(!is_array($data))wp_send_json_error(sb_tree_invalid()->get_error_message(),400);
        $lock='smartbeaver_sb_navigation_write_lock';
        $expires=(int)get_option($lock,0);
        if($expires&&$expires<time())delete_option($lock);
        if(!add_option($lock,time()+120,'',false))wp_send_json_error(sb_i('Ein Menü wird gerade gespeichert. Versuche es gleich erneut.','A menu is being saved. Try again shortly.',__('A menu is being saved. Try again shortly.','smartbeaver')),409);
        try{
            $menu=sb_tree_write($source,$id,$data);
        }finally{
            delete_option($lock);
        }
    }else wp_send_json_error(null,400);
    if(is_wp_error($menu))wp_send_json_error($menu->get_error_message(),409);
    wp_send_json_success(['menu'=>$menu,'menus'=>sb_tree_catalog(),'overview'=>sb_menu_overview()]);
});
