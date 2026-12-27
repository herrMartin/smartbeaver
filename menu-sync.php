<?php
namespace PortfolioStudio;
defined('ABSPATH')||exit;

// Resolve by the linked object only. A matching title or a custom URL is not a binding.
function sb_menu_targets(){
    $targets=['pages'=>[],'posts'=>[]];
    $links=[];
    foreach(wp_get_nav_menus(['hide_empty'=>true]) as $menu){
        foreach((array)wp_get_nav_menu_items($menu->term_id) as $item){
            if(!$item||$item->type!=='post_type'||!in_array($item->object,['page','post'],true))continue;
            $links[$item->object][(int)$item->object_id][$item->ID]=[$menu->name,$item->post_title];
        }
    }
    $describe=static function($id,$type)use($links){
        $p=get_post($id);
        if(!$p||$p->post_type!==$type||!in_array($p->post_status,['publish','draft','private','future','pending'],true))return null;
        $items=$links[$type][$id]??[];
        ksort($items);
        $url=get_permalink($p);
        $path=$url?wp_make_link_relative($url):'';
        return ['id'=>$id,'title'=>$p->post_title,'path'=>$path,'status'=>$p->post_status,'items'=>$items,
            'heading'=>sb_matching_heading($p)!==null];
    };
    foreach(pages() as $key=>$id){
        if(!$id||in_array($key,['home','series','privacy'],true)||role($id)!==$key)continue;
        $page=$describe($id,get_post_type($id));
        if($page)$targets['pages'][$key]=$page;
    }
    foreach(array_keys($links['post']??[]) as $id){
        if(role($id)||!current_user_can('edit_post',$id))continue;
        $post=$describe($id,'post');
        if($post)$targets['posts'][$id]=$post;
    }
    ksort($targets['posts']);
    return $targets;
}

// Only the text of one plain heading may follow the title. Keep custom copy and block attributes.
function sb_matching_heading($post){
    $html=$post->post_content;
    if(substr_count(strtolower($html),'<h1')!==1||!preg_match('~<h1(?:\s[^<>]*)?>([^<>]+)</h1>~i',$html,$m,PREG_OFFSET_CAPTURE))return null;
    $plain=static fn($s)=>trim(html_entity_decode($s,ENT_QUOTES|ENT_HTML5,'UTF-8'));
    return $plain($m[1][0])===$plain($post->post_title)?$m[1]:null;
}
function sb_menu_revision($targets){
    return hash('sha256',serialize([$targets,get_option('smartbeaver_ps_menu_names',[])]));
}
function sb_menu_summary($target){
    $menus=[];
    foreach($target['items'] as $id=>[$name,$custom]){
        $menus[]=$name.' #'.$id.($custom!==''?' „'.$custom.'“':'');
    }
    return $target['title'].' · #'.$target['id'].' · '.$target['path']
        .($target['heading']?' · H1':'')
        .($menus?' · WordPress: '.implode(', ',$menus):' · '.sb_i('Kein WordPress-Menüeintrag','No WordPress menu entry',__('No WordPress menu entry','smartbeaver')));
}
function sb_menu_review($targets){
    ?>
    <input type="hidden" name="nav_revision" value="<?php echo esc_attr(sb_menu_revision($targets)); ?>">
    <template id="sb-rename-options">
        <option value=""><?php echo esc_html(sb_i('Keinen Beitrag ändern','Leave posts unchanged',__('Leave posts unchanged','smartbeaver'))); ?></option>
        <?php foreach($targets['posts'] as $id=>$post): ?>
        <option value="<?php echo (int)$id; ?>" data-summary="<?php echo esc_attr(sb_menu_summary($post)); ?>"><?php echo esc_html(wp_html_excerpt($post['title'],34,'…').' · #'.$id); ?></option>
        <?php endforeach; ?>
    </template>
    <div class="sb-menu-review" hidden tabindex="-1">
        <strong><?php echo esc_html(sb_i('Umbenennung prüfen','Review title changes',__('Review title changes','smartbeaver'))); ?></strong>
        <div data-renames></div>
        <p><?php echo esc_html(sb_i('„Einstellungen speichern“ übernimmt diese Namen.','Save settings applies these names.',__('Save settings applies these names.','smartbeaver'))); ?></p>
        <button type="button" class="button" data-discard-names><?php echo esc_html(sb_i('Umbenennung verwerfen','Discard name changes',__('Discard name changes','smartbeaver'))); ?></button>
    </div>
    <?php
}

function sb_menu_prepare($layout,&$names,$data){
    $before=get_option('smartbeaver_ps_menu_names',[]);
    $changes=[];
    foreach($layout as $group=>$rows){
        foreach($rows as $key=>$_){
            $value=$names[$group][$key]??'';
            if($value===($before[$group][$key]??'')&&empty($data['apply_name'][$group][$key]))continue;
            if($value===''||$key==='series')continue;
            sb_require(!isset($changes[$key])||$changes[$key]===$value);
            $changes[$key]=$value;
        }
    }
    if(!$changes&&$names===$before)return [];
    $targets=sb_menu_targets();
    sb_require(($data['nav_revision']??null)===sb_menu_revision($targets),
        'Die verknüpften Titel haben sich geändert. Bitte neu laden.','Linked titles changed. Please reload.');
    sb_require(!$changes||empty($_SERVER['HTTP_X_SMARTBEAVER_SAVE']),
        'Umbenennungen bitte über „Einstellungen speichern“ bestätigen.','Use Save settings to confirm name changes.');
    $updates=[];
    foreach($changes as $key=>$value){
        $page=$targets['pages'][$key]??null;
        sb_require($page!==null,'Seite nicht verknüpft.','Page not linked.');
        $objects=[$page];
        $extra=$data['rename_post'][$key]??'';
        if($extra!==''){
            sb_require(is_string($extra)&&isset($targets['posts'][$extra]));
            $objects[]=$targets['posts'][$extra];
        }
        foreach($objects as $obj){
            $id=$obj['id'];
            sb_require(current_user_can('edit_post',$id)&&(!$obj['items']||current_user_can('edit_theme_options')),
                'Keine Berechtigung für diese Umbenennung.','You cannot rename this item.');
            sb_require(!function_exists('wp_check_post_lock')||!wp_check_post_lock($id),
                'Ein Titel wird gerade bearbeitet. Bitte später erneut versuchen.','An item is being edited. Please retry later.');
            sb_require(!isset($updates[$id])||$updates[$id]['post_title']===$value,
                'Ein Beitrag kann nur einen Titel erhalten.','A post can only have one title.');
            $updates[$id]=['post_title'=>$value];
            $p=get_post($id);
            $heading=sb_matching_heading($p);
            if($heading&&$p->post_title!==$value){
                $updates[$id]['post_content']=substr_replace($p->post_content,esc_html($value),$heading[1],strlen($heading[0]));
            }
            // Empty nav_menu_item titles follow the linked title natively in WordPress.
            foreach($obj['items'] as $item=>[$menu,$alias]){
                if($alias!=='')$updates[$item]=['post_title'=>''];
            }
        }
        foreach($layout as $group=>$rows)if(isset($rows[$key]))$names[$group][$key]=$value;
    }
    return $updates;
}

// Preflight every target before the first write. Restore the fields already touched on failure.
function sb_menu_save($layout,$data){
    $before=get_option('smartbeaver_ps_menu_names',[]);
    $names=sb_menu_names($data['menu_names'],$layout);
    $updates=sb_menu_prepare($layout,$names,$data);
    $undo=[];
    try{
        foreach($updates as $id=>$fields){
            $old=get_post($id);
            if(!$old)throw new \RuntimeException();
            if($old->post_title===$fields['post_title'])continue;
            $prior=['ID'=>$id,'post_title'=>$old->post_title,'post_name'=>$old->post_name,'post_status'=>$old->post_status];
            if(isset($fields['post_content']))$prior['post_content']=$old->post_content;
            $result=wp_update_post(wp_slash(['ID'=>$id]+$fields),true);
            if(is_wp_error($result)||!$result)throw new \RuntimeException();
            $undo[]=$prior;
            $now=get_post($id);
            if(!$now||$now->post_name!==$old->post_name||$now->post_status!==$old->post_status||
                $now->post_title!==$fields['post_title']||$now->post_content!==($fields['post_content']??$old->post_content))throw new \RuntimeException();
        }
        update_option('smartbeaver_ps_menu_names',$names,false);
        if(get_option('smartbeaver_ps_menu_names',[])!==$names)throw new \RuntimeException();
    }catch(\Throwable $error){
        foreach(array_reverse($undo) as $row)wp_update_post(wp_slash($row),true);
        if(get_option('smartbeaver_ps_menu_names',[])!==$before)update_option('smartbeaver_ps_menu_names',$before,false);
        sb_require(false,'Umbenennung fehlgeschlagen. Bitte die Titel neu laden und prüfen.','Rename failed. Reload and review the titles.');
    }
}
