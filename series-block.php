<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

const SB_SERIES_BLOCK = 'smartbeaver/series-gallery';
const SB_HOME_BLOCK = 'smartbeaver/home-gallery';
const SB_SERIES_FIELD = 'smartbeaver_series_gallery';
const SB_SERIES_PLACED = '_smartbeaver_ps_series_block_placed';
const SB_HOME_PLACED = '_smartbeaver_ps_home_block_placed';

function sb_series_block_markup(){
    return '<!-- wp:'.SB_SERIES_BLOCK.' /-->';
}

function sb_home_block_markup(){
    return '<!-- wp:'.SB_HOME_BLOCK.' /-->';
}

function sb_series_devices(){
    return ['desktop','tablet','mobile'];
}

function sb_assign_series($id,$location='sub'){
    $config=configuration();
    $key='series-'.$id;
    $config['pages'][$key]=$id;
    if(!update_option('smartbeaver_ps_configuration',$config,false)&&configuration()!==$config)return '';
    $nav=nav_layout();
    $nav['sub'][$key]=$location!=='main';
    if($location==='main')$nav['main'][$key]=true;
    if(!update_option('smartbeaver_ps_layout',$nav,false)&&get_option('smartbeaver_ps_layout',[])!==$nav)return '';
    return $key;
}

function sb_series_target($id){
    $config=configuration();
    $role=$id?array_search((int)$id,$config['pages'],true):false;
    if(is_string($role)&&($role==='home'||str_starts_with($role,'series-')))return $role;
    if($role!==false||($id&&in_array((int)$id,[(int)$config['imprint'],(int)get_option('page_for_posts'),(int)get_option('wp_page_for_privacy_policy'),(int)(form_binding()['page']??0)],true)))return '';
    return current_user_can('manage_options')?'new':'';
}

function sb_series_state($id){
    $target=sb_series_target($id);
    $assigned=$target!==''&&$target!=='new';
    $home=$target==='home';
    $custom=sb_page_config($id);
    $defaults=get_option('smartbeaver_ps_grid',[])+sb_grid_defaults();
    $columns=$standard=[];
    foreach(sb_series_devices() as $device){
        $name='grid_cols_'.$device;
        $columns[$device]=(int)($custom[$name]??0);
        $standard[$device]=(int)$defaults[$name];
    }
    $data=[
        'ids'=>$assigned?array_values(array_map('intval',gallery_ids($target))):[],
        'layout'=>$custom['grid_layout']??'',
        'columns'=>$columns,
        'align'=>get_post_meta($id,'_smartbeaver_ps_align_menu',true)==='1',
    ];
    if($home){
        [$primary,$secondary]=sb_home_views($defaults);
        $data['homeLayout']=[
            'primary'=>$primary,
            'secondary'=>$secondary,
            'desktop'=>$defaults['grid_home_style'],
            'tablet'=>$defaults['grid_home_tablet'],
            'mobile'=>$defaults['grid_home_phone'],
        ];
    }
    $placed=(bool)get_post_meta($id,$home?SB_HOME_PLACED:SB_SERIES_PLACED,true);
    $revision=hash('sha256',serialize([$target,$placed,$data]));
    return $data+[
        'revision'=>$revision,'placed'=>$placed,'eligible'=>$target!=='',
        'legacy'=>$assigned&&!$placed&&!has_block($home?SB_HOME_BLOCK:SB_SERIES_BLOCK,$id),
        'kind'=>$home?'home':'series',
        'defaultLayout'=>$defaults['grid_layout'],'defaultColumns'=>$standard,
    ];
}

function sb_series_validate($value,$current){
    if(($value['revision']??null)!==$current['revision']){
        return new \WP_Error('smartbeaver_gallery_changed',sb_i('Die Galerie wurde inzwischen geändert. Lade die Seite neu, bevor du die Galerie erneut bearbeitest.','The gallery has changed. Reload the page before editing it again.',__('The gallery has changed. Reload the page before editing it again.','smartbeaver')),['status'=>409]);
    }
    $layout=$value['homeLayout']??[];
    if($current['kind']==='home'&&(isset($layout['primary'])||isset($layout['secondary']))
        &&(!is_string($layout['primary']??null)||!is_string($layout['secondary']??null)||!sb_valid_series_views($layout['primary'],$layout['secondary']))){
        return new \WP_Error('smartbeaver_invalid_layout',sb_i('Prüfe die beiden Vollbildlayouts.','Check both fullscreen layouts.',__('Check both fullscreen layouts.','smartbeaver')),['status'=>400]);
    }
    $ids=array_values(wp_parse_id_list($value['ids']));
    $added=array_diff($ids,$current['ids']);
    sb_prime_photos($added);
    foreach($added as $id){
        if(!wp_attachment_is_image($id)||!current_user_can('read_post',$id)){
            return new \WP_Error('smartbeaver_invalid_photo',sb_i('Ein neues Foto ist nicht verfügbar.','A newly selected photo is unavailable.',__('A newly selected photo is unavailable.','smartbeaver')),['status'=>400]);
        }
    }
    return $ids;
}

function sb_series_rest_prepare($post,$request){
    // Autosaves can contain a draft block, but must never update the live gallery.
    if(is_wp_error($post)||str_contains($request->get_route(),'/autosaves'))return $post;
    $id=(int)$request['id'];
    $value=$request[SB_SERIES_FIELD];
    $previous=$id?get_post_field('post_content',$id,'raw'):'';
    $content=$post->post_content??$previous;
    $has_series=has_block(SB_SERIES_BLOCK,$content);
    $has_home=has_block(SB_HOME_BLOCK,$content);
    if(!$has_series&&!$has_home&&!$value&&!has_block(SB_SERIES_BLOCK,$previous)&&!has_block(SB_HOME_BLOCK,$previous))return $post;
    $state=sb_series_state($id);
    $home=$state['kind']==='home';
    $has_block=$home?$has_home:$has_series;
    $previous_has_block=has_block($home?SB_HOME_BLOCK:SB_SERIES_BLOCK,$previous);
    if(($home?$has_series:$has_home)||!$state['eligible']){
        if(!$has_series&&!$has_home&&!$value)return $post;
        if(!$value&&!isset($post->post_content))return $post;
        return new \WP_Error('smartbeaver_gallery_unavailable',sb_i('Der Galerieblock passt nicht zur SmartBeaver-Zuordnung dieser Seite.','The gallery block does not match this page’s SmartBeaver assignment.',__('The gallery block does not match this page’s SmartBeaver assignment.','smartbeaver')),['status'=>403]);
    }
    if($value&&$has_block){
        $valid=sb_series_validate($value,$state);
        if(is_wp_error($valid))return $valid;
    }
    // A block without photo edits still needs to record its position and, for new series, its assignment.
    $request[SB_SERIES_FIELD]=array_replace($has_block&&$value?$value:$state,[
        'mark'=>$has_block||$previous_has_block||!empty($value['placed']),
    ]);
    return $post;
}

function sb_series_rest_update($value,$post){
    $id=$post->ID;
    if(!current_user_can('edit_post',$id)||($target=sb_series_target($id))===''){
        return new \WP_Error('smartbeaver_series_access',sb_i('Keine Berechtigung für diese Serie.','You cannot edit this series.',__('You cannot edit this series.','smartbeaver')),['status'=>403]);
    }
    $home=$target==='home';
    $placed=$home?SB_HOME_PLACED:SB_SERIES_PLACED;
    $has_block=has_block($home?SB_HOME_BLOCK:SB_SERIES_BLOCK,$post);
    if($has_block){
        $current=sb_series_state($id);
        $ids=sb_series_validate($value,$current);
        if(is_wp_error($ids))return $ids;
        if($target==='new'){
            $target=sb_assign_series($id);
            if(!$target)return sb_series_save_error();
        }
        if($ids!==$current['ids']){
            $photos=get_option('smartbeaver_ps_photos',[]);
            $photos[$target]=$ids;
            if(!save_galleries($photos))return sb_series_save_error();
        }
        if($home){
            $layout=$value['homeLayout']??$current['homeLayout'];
            if($layout!=$current['homeLayout']){
                $grid=get_option('smartbeaver_ps_grid',[]);
                $changedViews=isset($layout['primary'],$layout['secondary'])&&
                    [$layout['primary'],$layout['secondary']]!==sb_home_views($grid);
                if($changedViews){
                    $grid=sb_home_layout_settings($grid,$layout['primary'],$layout['secondary']);
                }elseif($layout['desktop']!==$current['homeLayout']['desktop']){
                    $grid['grid_home_style']=$layout['desktop'];
                    unset($grid['grid_home_primary'],$grid['grid_home_secondary']);
                }
                $grid['grid_home_tablet']=$layout['tablet'];
                $grid['grid_home_phone']=$layout['mobile'];
                if(!update_option('smartbeaver_ps_grid',$grid,false)&&get_option('smartbeaver_ps_grid',[])!==$grid)return sb_series_save_error();
                if($changedViews){
                    $start=$layout['primary']==='clean'?'clean':'shuffle';
                    if($start!==sb_buttons()['start'])update_option('smartbeaver_ps_buttons',['start'=>$start]+get_option('smartbeaver_ps_buttons',[]),false);
                }
            }
        }else{
            $space=(array)get_post_meta($id,'_smartbeaver_ps_grid_space',true);
            $next_space=$space;
            foreach(sb_series_devices() as $device){
                $name='grid_cols_'.$device;
                if($value['columns'][$device])$next_space[$name]=(string)$value['columns'][$device];
                else unset($next_space[$name]);
            }
            if($next_space!==$space&&!sb_series_write_meta($id,'_smartbeaver_ps_grid_space',$next_space))return sb_series_save_error();
            if($value['layout']!==$current['layout']&&!sb_series_write_meta($id,'_smartbeaver_ps_grid_layout',$value['layout']))return sb_series_save_error();
            if($value['align']!==$current['align']&&!sb_series_write_meta($id,'_smartbeaver_ps_align_menu',$value['align']?'1':''))return sb_series_save_error();
        }
    }
    if($value['mark']&&!get_post_meta($id,$placed,true)&&!update_post_meta($id,$placed,'1'))return sb_series_save_error();
    if($has_block||$value['mark'])sb_clear_cache();
    return true;
}

function sb_series_save_error(){
    return new \WP_Error('smartbeaver_gallery_save',sb_i('Die Galerie konnte nicht vollständig gespeichert werden. Bitte lade die Seite neu und prüfe die Änderungen.','The gallery could not be saved completely. Reload the page and check the changes.',__('The gallery could not be saved completely. Reload the page and check the changes.','smartbeaver')),['status'=>500]);
}

function sb_series_write_meta($id,$name,$value){
    if($value!=='')return (bool)update_post_meta($id,$name,$value);
    return !metadata_exists('post',$id,$name)||delete_post_meta($id,$name);
}

add_action('rest_api_init',static function(){
    $columns=[];
    foreach(sb_series_devices() as $device){
        $columns[$device]=['type'=>'integer','minimum'=>0,'maximum'=>sb_ranges()['grid_cols_'.$device][1],'required'=>true];
    }
    register_rest_field(['page','post'],SB_SERIES_FIELD,[
        'get_callback'=>static fn($post)=>current_user_can('edit_post',$post['id'])?sb_series_state($post['id']):null,
        'update_callback'=>__NAMESPACE__.'\\sb_series_rest_update',
        'schema'=>[
            'type'=>'object','context'=>['edit'],
            'properties'=>[
                'ids'=>['type'=>'array','items'=>['type'=>'integer','minimum'=>1],'required'=>true],
                'layout'=>['type'=>'string','enum'=>['','masonry','grid'],'required'=>true],
                'columns'=>['type'=>'object','properties'=>$columns,'required'=>true],
                'align'=>['type'=>'boolean','required'=>true],
                'revision'=>['type'=>'string','required'=>true],
                'placed'=>['type'=>'boolean'],
                'homeLayout'=>['type'=>'object','properties'=>[
                    'primary'=>['type'=>'string','enum'=>array_keys(sb_home_layout_names('en'))],
                    'secondary'=>['type'=>'string','enum'=>array_merge(['none'],array_keys(sb_home_layout_names('en')))],
                    'desktop'=>['type'=>'string','enum'=>['table','offset','line','exhibition','pairs'],'required'=>true],
                    'tablet'=>['type'=>'string','enum'=>['auto','table','offset'],'required'=>true],
                    'mobile'=>['type'=>'string','enum'=>['auto','table','offset'],'required'=>true],
                ]],
            ],
        ],
    ]);
    foreach(['page','post'] as $type)add_filter('rest_pre_insert_'.$type,__NAMESPACE__.'\\sb_series_rest_prepare',10,2);
});

add_action('init',static function(){
    $handle=BASE.'-series-block';
    wp_register_script($handle,sb_asset_url('series-block.js'),[
        'wp-blocks','wp-block-editor','wp-components','wp-core-data','wp-data','wp-editor','wp-element','wp-plugins',
    ],sb_version(),true);
    wp_register_style($handle,sb_asset_url('series-block.css'),[],sb_version());
    $titles=[SB_SERIES_BLOCK=>sb_i('SmartBeaver-Seriengalerie','SmartBeaver Series Gallery',__('SmartBeaver Series Gallery','smartbeaver')),
        SB_HOME_BLOCK=>sb_i('SmartBeaver-Startgalerie','SmartBeaver Homepage Gallery',__('SmartBeaver Homepage Gallery','smartbeaver'))];
    foreach($titles as $name=>$title){
        register_block_type($name,[
            'api_version'=>3,'title'=>$title,
            'category'=>'media','icon'=>'format-gallery','supports'=>['html'=>false,'multiple'=>false,'reusable'=>false],
            'uses_context'=>['postId'],'editor_script'=>$handle,'editor_style'=>$handle,
            'render_callback'=>static function($attrs,$content,$block)use($name){
                $id=(int)($block->context['postId']??0);
                if(!$id||$id!==get_queried_object_id()||post_password_required($id))return '';
                $key=role($id);
                $matches=$name===SB_HOME_BLOCK?$key==='home':str_starts_with($key,'series-');
                return $matches?gallery($key,''):'';
            },
        ]);
    }
});

add_action('enqueue_block_editor_assets',static function(){
    $screen=get_current_screen();
    if($screen->base!=='post'||!in_array($screen->post_type,['page','post'],true))return;
    $handle=BASE.'-series-block';
    wp_localize_script($handle,'smartBeaverSeriesBlock',['language'=>sb_languages()['admin'],'pairsUrl'=>current_user_can('manage_options')?admin_url('admin.php?page=smartbeaver-studio#pairs'):'']);
    wp_enqueue_script($handle);
});
