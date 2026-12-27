<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;
require_once __DIR__.'/menu-visuals.php';

function sb_classic_invalid(){
    return new \WP_Error('invalid_menu',sb_i('Das Menü ist unvollständig oder ungültig. Lade es neu und prüfe die Einträge in WordPress.','The menu is incomplete or invalid. Reload it and check the entries in WordPress.',__('The menu is incomplete or invalid. Reload it and check the entries in WordPress.','smartbeaver')));
}

function sb_classic_label($text){
    return trim(html_entity_decode(wp_strip_all_tags((string)$text),ENT_QUOTES|ENT_HTML5,'UTF-8'));
}

// Keep the raw posts and metadata server-side. The menu API normally renumbers
// menu_order, filters invalid links and abbreviates descriptions for display.
function sb_classic_read(int $id,&$source=null){
    $source=[];
    $name='';
    $branches=[];
    if($id){
        $menu=wp_get_nav_menu_object($id);
        if(!$menu||(int)$menu->term_id!==$id)return sb_classic_invalid();
        $name=sb_classic_label($menu->name);
        $ids=get_objects_in_term($id,'nav_menu');
        if(is_wp_error($ids))return sb_classic_invalid();
        $posts=$ids?get_posts([
            'post_type'=>'nav_menu_item','post__in'=>$ids,'post_status'=>['publish','draft'],
            'numberposts'=>-1,'orderby'=>['menu_order'=>'ASC','ID'=>'ASC'],'update_menu_item_cache'=>true,
        ]):[];
        if(count($posts)!==count($ids))return sb_classic_invalid();
        foreach($posts as $post){
            // A shared post would also change (or be deleted from) another menu.
            $terms=get_the_terms($post,'nav_menu');
            if(!$terms||is_wp_error($terms)||count($terms)!==1||(int)reset($terms)->term_id!==$id)return sb_classic_invalid();
            $item=wp_setup_nav_menu_item(clone $post);
            $key='c'.$post->ID;
            $parent=$item->menu_item_parent?'c'.(int)$item->menu_item_parent:'';
            $url=is_string($item->url??null)?$item->url:'';
            $kind=match($item->type){
                'post_type'=>'post',
                'custom'=>$url==='#'?'group':'custom',
                default=>'other',
            };
            $row=[
                'key'=>$key,'parent'=>$parent,'kind'=>$kind,'objectId'=>$kind==='post'?(int)$item->object_id:0,
                'label'=>sb_classic_label($item->title??$post->post_title),'url'=>$url,
                'blank'=>$item->target==='_blank','hidden'=>get_post_meta($post->ID,'_smartbeaver_sb_menu_hidden',true)==='1',
                'typeLabel'=>$kind==='group'?sb_i('Gruppe','Group',__('Group','smartbeaver')):sb_classic_label($item->type_label??$item->type),
            ]+sb_menu_visual_read(get_post_meta($post->ID,SB_MENU_VISUAL_META,true));
            if(!empty($item->_invalid)||$post->post_status!=='publish'){
                $row['locked']=true;
                $row['typeLabel'].=' · '.($post->post_status==='draft'?sb_i('Entwurf','Draft',__('Draft','smartbeaver')):sb_i('Ungültig','Invalid',__('Invalid','smartbeaver')));
            }
            $branches[$parent][]=$row;
            $meta=get_post_meta($post->ID);
            ksort($meta);
            $source[$key]=['post'=>$post,'meta'=>$meta];
        }
    }

    // Walk by parent IDs. A native menu's numeric order need not be preorder.
    $pending=array_reverse($branches['']??[]);
    $items=[];
    while($pending){
        $row=array_pop($pending);
        $items[]=$row;
        foreach(array_reverse($branches[$row['key']]??[]) as $child)$pending[]=$child;
    }
    if(count($items)!==count($source))return sb_classic_invalid();
    $revision=hash('sha256',serialize([$id,$name,$items,$source,sb_primary_menu_id(),sb_additional_menu_id(),sb_menu_drafts_enabled()]));
    return compact('id','name','revision','items');
}

// The shared tree validator has already checked field types, depth and preorder.
// Check identities, explicit removals and every new target before the first write.
function sb_classic_plan($state,$data){
    $old=array_column($state['items'],null,'key');
    $plan=[];
    foreach($data['items'] as $row){
        $key=$row['key'];
        $prior=$old[$key]??null;
        if(isset($plan[$key])||($row['parent']!==''&&!isset($plan[$row['parent']])))return sb_classic_invalid();
        if($prior){
            if($row['kind']!==$prior['kind']||$row['objectId']!==$prior['objectId'])return sb_classic_invalid();
            if(in_array($row['kind'],['post','other'],true)&&$row['url']!==$prior['url'])return sb_classic_invalid();
            if(!empty($prior['locked'])){
                foreach(['label','url','blank','hidden'] as $field)if($row[$field]!==$prior[$field])return sb_classic_invalid();
            }
            unset($old[$key]);
        }elseif(!preg_match('/^n[0-9]+$/D',$key)||!in_array($row['kind'],['custom','group','post'],true)){
            return sb_classic_invalid();
        }
        if($row['kind']!=='post'&&$row['objectId']!==0)return sb_classic_invalid();
        $visual=sb_menu_visual_edit($row,$prior);
        if(is_wp_error($visual))return $visual;
        $row['visual']=$visual;
        $entry=['row'=>$row,'prior'=>$prior];
        if(!$prior||$row['label']!==$prior['label']){
            $label=sanitize_text_field($row['label']);
            if($label==='')return sb_classic_invalid();
            $entry['title']=$label;
        }
        if(!$prior&&$row['kind']==='post'){
            $post=$row['objectId']>0?get_post($row['objectId']):null;
            $type=$post?get_post_type_object($post->post_type):null;
            if(!$type||!$type->show_in_nav_menus||!is_post_type_viewable($type)
                ||!in_array($post->post_status,['publish','private','draft','future','pending'],true)
                ||!current_user_can('read_post',$post->ID)
                ||($post->post_status!=='publish'&&!current_user_can('edit_post',$post->ID)))return sb_classic_invalid();
            $entry['object']=$post->post_type;
            // An empty override follows future changes to the linked post title.
            if($entry['title']===$post->post_title||$entry['title']===sb_classic_label(get_the_title($post)))$entry['title']='';
        }
        if($row['kind']==='group')$entry['url']='#';
        if($row['kind']==='custom'&&(!$prior||$row['url']!==$prior['url'])){
            if(!sb_tree_url($row['url']))return sb_classic_invalid();
            $entry['url']=sanitize_url($row['url']);
            if($entry['url']==='')return sb_classic_invalid();
        }
        $plan[$key]=$entry;
    }
    foreach($data['remove']??[] as $key){
        if(!isset($old[$key]))return sb_classic_invalid();
        unset($old[$key]);
    }
    return $old?sb_classic_invalid():$plan;
}

// Patch existing menu posts in place. Re-submitting all their fields through
// wp_update_nav_menu_item() would re-sanitize unrelated classes, XFN and URLs.
function sb_classic_change($post,$fields,$meta){
    $id=$post->ID;
    foreach($fields as $field=>$value)if($post->$field===$value)unset($fields[$field]);
    if($fields&&wp_update_post(wp_slash(['ID'=>$id]+$fields),true)!==$id)throw new \RuntimeException();
    foreach($meta as $key=>$value){
        if($value===null)delete_post_meta($id,$key);
        else update_post_meta($id,$key,wp_slash($value));
        if($value===null?metadata_exists('post',$id,$key):get_post_meta($id,$key,true)!==$value)throw new \RuntimeException();
    }
    $saved=get_post($id);
    if(!$saved||$saved->post_type!=='nav_menu_item')throw new \RuntimeException();
    foreach($fields as $field=>$value)if($saved->$field!==$value)throw new \RuntimeException();
}

function sb_classic_write($menu,$entry,$source,$parent,$position,&$created){
    $row=$entry['row'];
    $prior=$entry['prior'];
    $target=$row['blank']?'_blank':'';
    $meta=[];
    if($prior){
        $post=$source['post'];
        $fields=['menu_order'=>$position];
        if(isset($entry['title']))$fields['post_title']=$entry['title'];
        if($parent!==(int)substr($prior['parent'],1))$meta['_menu_item_menu_item_parent']=(string)$parent;
        if($prior['blank']!==$row['blank'])$meta['_menu_item_target']=$target;
        if(isset($entry['url'])&&$entry['url']!==$prior['url'])$meta['_menu_item_url']=$entry['url'];
    }else{
        // Core can insert the post and then fail when attaching the term.
        $track=static function($term,$item)use($menu,&$created){
            if((int)$term===$menu)$created[]=(int)$item;
        };
        add_action('wp_add_nav_menu_item',$track,1,2);
        try{
            $id=wp_update_nav_menu_item($menu,0,[
                'menu-item-type'=>isset($entry['object'])?'post_type':'custom',
                'menu-item-object'=>$entry['object']??'custom','menu-item-object-id'=>$row['objectId'],
                'menu-item-status'=>'publish','menu-item-position'=>$position,'menu-item-parent-id'=>$parent,
                'menu-item-title'=>wp_slash($entry['title']),'menu-item-target'=>$target,'menu-item-url'=>$entry['url']??'',
            ]);
        }finally{
            remove_action('wp_add_nav_menu_item',$track,1);
        }
        if(is_wp_error($id)||!$id||!is_nav_menu_item($id))throw new \RuntimeException();
        $post=get_post($id);
        $fields=[];
    }
    if($row['hidden']!==($prior['hidden']??false))$meta['_smartbeaver_sb_menu_hidden']=$row['hidden']?'1':null;
    if($row['visual']!==($prior['visual']??''))$meta[SB_MENU_VISUAL_META]=$row['visual']===''?null:$row['visual'];
    sb_classic_change($post,$fields,$meta);
    return $post->ID;
}

function sb_classic_undo($menu,$created,$touched,$source,$new,$locations){
    if($new&&sb_primary_menu_id()===$menu)set_theme_mod('nav_menu_locations',$locations);
    foreach(array_reverse($created) as $id)if(is_nav_menu_item($id))wp_delete_post($id,true);
    if($new){
        if($menu&&get_objects_in_term($menu,'nav_menu')===[])wp_delete_nav_menu($menu);
        return;
    }
    foreach(array_reverse($touched) as $key){
        $post=$source[$key]['post'];
        $id=$post->ID;
        if(!is_nav_menu_item($id))continue;
        if(!is_object_in_term($id,'nav_menu',$menu))wp_set_object_terms($id,[$menu],'nav_menu',true);
        foreach(['_menu_item_menu_item_parent','_menu_item_target','_menu_item_url','_smartbeaver_sb_menu_hidden','_menu_item_orphaned',SB_MENU_VISUAL_META] as $field){
            if(isset($source[$key]['meta'][$field]))update_post_meta($id,$field,wp_slash($source[$key]['meta'][$field][0]));
            else delete_post_meta($id,$field);
        }
        wp_update_post(wp_slash([
            'ID'=>$id,'menu_order'=>$post->menu_order,'post_title'=>$post->post_title,
            'post_status'=>$post->post_status,'post_name'=>$post->post_name,
        ]),true);
    }
}

function sb_classic_save(int $id,array $data){
    $state=sb_classic_read($id,$source);
    if(is_wp_error($state))return $state;
    $assign=!empty($data['assignMain']);
    if(($data['revision']??null)!==$state['revision']||($assign&&($id||sb_primary_menu_id()))){
        return new \WP_Error('stale',sb_i('Das Menü oder seine Zuweisung hat sich geändert. Bitte neu laden.','The menu or its assignment changed. Please reload.',__('The menu or its assignment changed. Please reload.','smartbeaver')));
    }
    $plan=sb_classic_plan($state,$data);
    if(is_wp_error($plan))return $plan;
    $locations=get_nav_menu_locations();
    $new=!$id;
    $protect=sb_menu_drafts_enabled()&&($assign||in_array($id,sb_active_menus(),true));
    $before=$protect?sb_menu_draft_candidates(nav_layout()):[];
    $created=$touched=$removed=$keys=[];
    $sync=__NAMESPACE__.'\sb_sync_menu_drafts';
    $queued=has_action('shutdown',$sync);
    $error=new \WP_Error('write',sb_i('Das Menü konnte nicht gespeichert werden. Lade es neu und prüfe die Einträge.','The menu could not be saved. Reload and check the entries.',__('The menu could not be saved. Reload and check the entries.','smartbeaver')));
    try{
        if($new){
            $name=sanitize_text_field($data['name']??'');
            if($name==='')return sb_classic_invalid();
            $result=wp_create_nav_menu(wp_slash($name));
            if(is_wp_error($result)||!$result)return new \WP_Error('menu_name',sb_i('Das Menü konnte nicht erstellt werden. Prüfe den Namen oder wähle einen anderen.','Could not create the menu. Check the name or choose another.',__('Could not create the menu. Check the name or choose another.','smartbeaver')));
            $id=(int)$result;
        }
        foreach($plan as $key=>$entry){
            $parent=$keys[$entry['row']['parent']]??0;
            if(isset($source[$key]))$touched[]=$key;
            $keys[$key]=sb_classic_write($id,$entry,$source[$key]??null,$parent,count($keys)+1,$created);
        }
        // Stage explicit removals as native orphaned menu drafts. Until all
        // checks pass the original IDs and third-party fields are recoverable.
        foreach($data['remove']??[] as $key){
            $post=$source[$key]['post'];
            $touched[]=$key;
            if(wp_remove_object_terms($post->ID,[$id],'nav_menu')!==true)throw new \RuntimeException();
            sb_classic_change($post,['post_status'=>'draft'],['_menu_item_orphaned'=>(string)time()]);
            $removed[]=$post->ID;
        }
        if($assign){
            if(sb_primary_menu_id()||$locations!==get_nav_menu_locations())throw new \RuntimeException();
            set_theme_mod('nav_menu_locations',array_replace($locations,[SB_MENU_MAIN=>$id]));
            if(sb_primary_menu_id()!==$id)throw new \RuntimeException();
        }
        // Same completion hook as wp_nav_menu_update_menu_items(). The menu's
        // own slug, description, term metadata and auto-add option stay intact.
        do_action(SmartBeaver_Integrations::MENU_UPDATED,$id,[]);
        $saved=sb_classic_read($id,$actual);
        if(is_wp_error($saved)||count($saved['items'])!==count($plan))throw new \RuntimeException();
        $i=0;
        foreach($plan as $key=>$entry){
            $row=$entry['row'];
            $item=$saved['items'][$i++];
            if($item['key']!=='c'.$keys[$key]||$item['parent']!==($row['parent']===''?'':'c'.$keys[$row['parent']])
                ||$item['objectId']!==$row['objectId']||$item['hidden']!==$row['hidden']||$item['blank']!==$row['blank']
                ||$item['visual']!==$row['visual']
                ||(isset($entry['url'])&&$item['url']!==$entry['url'])
                ||(isset($entry['title'])&&$actual[$item['key']]['post']->post_title!==$entry['title']))throw new \RuntimeException();
        }
        if($protect&&array_diff(sb_menu_draft_candidates(nav_layout()),$before)){
            $error=new \WP_Error('menu_drafts',sb_i('Die Entwurfsregel würde Inhalte auf Entwurf setzen. Lass die betroffenen Seiten und Beiträge im aktiven Menü sichtbar oder deaktiviere zuerst die Regel unter Navigation.','The draft rule would move content to draft. Keep the affected pages and posts visible in the active menu or first disable the rule under Navigation.',__('The draft rule would move content to draft. Keep the affected pages and posts visible in the active menu or first disable the rule under Navigation.','smartbeaver')));
            throw new \RuntimeException();
        }
    }catch(\Throwable $failure){
        sb_classic_undo($id,$created,$touched,$source,$new,$locations);
        return $error;
    }finally{
        // The native hooks schedule a site-wide draft sweep. This editor must
        // never change the publication status of a linked page or post.
        if($queued===false)remove_action('shutdown',$sync);
    }
    foreach($removed as $item)wp_delete_post($item,true);
    return $saved;
}
