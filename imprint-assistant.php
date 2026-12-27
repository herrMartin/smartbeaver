<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_imprint_fields(){
    return [
        'provider'=>[sb_i('Vollständiger Name oder Firma einschließlich Rechtsform','Full name or company name and legal form',__('Full name or company name and legal form','smartbeaver')),'text',true,240],
        'brand'=>[sb_i('Geschäftsbezeichnung (optional)','Trading name (optional)',__('Trading name (optional)','smartbeaver')),'text',false,240],
        'address'=>[sb_i('Ladungsfähige Anschrift','Full business address',__('Full business address','smartbeaver')),'textarea',true,600],
        'email'=>[sb_i('Öffentliche E-Mail-Adresse','Public email address',__('Public email address','smartbeaver')),'email',true,254],
        'phone'=>[sb_i('Telefonnummer (optional)','Phone number (optional)',__('Phone number (optional)','smartbeaver')),'tel',false,80],
        'representative'=>[sb_i('Vertretungsberechtigte Person (falls zutreffend)','Authorized representative (if applicable)',__('Authorized representative (if applicable)','smartbeaver')),'text',false,240],
        'register'=>[sb_i('Register, Registergericht und Registernummer (falls zutreffend)','Register, registration authority and registration number (if applicable)',__('Register, registration authority and registration number (if applicable)','smartbeaver')),'text',false,240],
        'vat_id'=>[sb_i('Umsatzsteuer-Identifikationsnummer (falls vorhanden)','VAT identification number (if applicable)',__('VAT identification number (if applicable)','smartbeaver')),'text',false,80],
        'business_id'=>[sb_i('Wirtschafts-Identifikationsnummer (falls vorhanden)','Business identification number (if applicable)',__('Business identification number (if applicable)','smartbeaver')),'text',false,80],
        'additional'=>[sb_i('Weitere Pflichtangaben (falls zutreffend)','Additional required information (if applicable)',__('Additional required information (if applicable)','smartbeaver')),'textarea',false,2000],
    ];
}

function sb_imprint_blocks($fields,$de){
    $heading=static fn($text)=>'<!-- wp:heading --><h2 class="wp-block-heading">'.esc_html($text).'</h2><!-- /wp:heading -->';
    $paragraph=static fn($html)=>'<!-- wp:paragraph --><p>'.$html.'</p><!-- /wp:paragraph -->';
    $multiline=static fn($text)=>implode('<br>',array_map('esc_html',explode("\n",str_replace("\r",'',$text))));

    $address='<strong>'.esc_html($fields['provider']).'</strong>';
    if($fields['brand']!==''&&$fields['brand']!==$fields['provider'])$address.='<br>'.esc_html($fields['brand']);
    $address.='<br>'.$multiline($fields['address']);

    $email=$fields['email'];
    $contact=($de?'E-Mail ':'Email ').'<a href="'.esc_url('mailto:'.$email).'">'.esc_html($email).'</a>';
    if($fields['phone']!==''){
        $number=preg_replace('/[\s().\/-]+/','',$fields['phone']);
        $label=esc_html($fields['phone']);
        if(preg_match('/^\+?[0-9]{3,20}$/D',$number))$label='<a href="'.esc_url('tel:'.$number).'">'.$label.'</a>';
        $contact.='<br>'.($de?'Telefon ':'Phone ').$label;
    }

    $blocks=[
        $heading($de?'Anbieter dieser Website':'Website provider'),
        $paragraph($address),
        $heading($de?'Kontakt':'Contact'),
        $paragraph($contact),
    ];
    $optional=[
        'representative'=>$de?'Vertretung':'Authorized representative',
        'register'=>$de?'Registereintrag':'Registration',
        'vat_id'=>$de?'Umsatzsteuer-Identifikationsnummer':'VAT identification number',
        'business_id'=>$de?'Wirtschafts-Identifikationsnummer':'Business identification number',
        'additional'=>$de?'Weitere Angaben':'Additional information',
    ];
    foreach($optional as $key=>$label){
        if($fields[$key]==='')continue;
        $blocks[]=$heading($label);
        $blocks[]=$paragraph($multiline($fields[$key]));
    }
    return implode("\n\n",$blocks);
}

function sb_create_imprint_draft($submitted){
    if(!current_user_can('manage_options')||!current_user_can(get_post_type_object('page')->cap->create_posts)){
        return new \WP_Error('access',sb_i('Keine Berechtigung.','You cannot create this page.',__('You cannot create this page.','smartbeaver')));
    }

    $fields=[];
    foreach(sb_imprint_fields() as $key=>[$label,$type,$required,$limit]){
        $value=is_string($submitted[$key]??null)?trim($submitted[$key]):'';
        $clean=$type==='textarea'?sanitize_textarea_field($value):sanitize_text_field($value);
        if(($required&&$clean==='')||mb_strlen($clean,'UTF-8')>$limit){
            return new \WP_Error('field',sprintf(sb_i('Bitte prüfe das Feld „%s“.','Check the field “%s”.'),$label));
        }
        $fields[$key]=$clean;
    }
    if(!is_email($fields['email']))return new \WP_Error('email',sb_i('Bitte gib eine gültige öffentliche E-Mail-Adresse ein.','Enter a valid public email address.',__('Enter a valid public email address.','smartbeaver')));

    $de=($submitted['language']??(sb_de()?'de':'en'))!=='en';
    $title=$de?'Impressum':'Legal notice';
    $content=sb_imprint_blocks($fields,$de);
    $fingerprint=hash('sha256',$title."\n".$content);

    require_once ABSPATH.'wp-admin/includes/class-wp-upgrader.php';
    if(!\WP_Upgrader::create_lock('smartbeaver_ps_example_page',60)){
        return new \WP_Error('busy',sb_i('Eine Seite wird gerade erstellt. Bitte versuche es erneut.','A page is being created. Try again.',__('A page is being created. Try again.','smartbeaver')));
    }
    try{
        $id=sb_own_draft('_smartbeaver_ps_imprint_assistant',$fingerprint);
        if(!$id){
            $id=wp_insert_post(wp_slash([
                'post_type'=>'page','post_status'=>'draft','post_title'=>$title,'post_content'=>$content,
                'comment_status'=>'closed','ping_status'=>'closed','meta_input'=>['_smartbeaver_ps_imprint_assistant'=>$fingerprint],
            ]),true);
            if(is_wp_error($id))return $id;
        }

        $config=configuration();
        $assigned=(int)$config['imprint'];
        if((!$assigned||!get_post($assigned))&&!in_array($id,array_map('intval',$config['pages']),true)
            &&$id!==(int)get_option('wp_page_for_privacy_policy')&&$id!==(int)get_option('page_for_posts')){
            $config['imprint']=$id;
            update_option('smartbeaver_ps_configuration',$config,false);
        }
        return $id;
    }finally{
        \WP_Upgrader::release_lock('smartbeaver_ps_example_page');
    }
}

add_action('admin_post_smartbeaver_ps_create_imprint_draft',static function(){
    check_admin_referer('smartbeaver_ps_create_imprint_draft');
    $id=sb_create_imprint_draft(sb_form_fields($_POST,array_merge(['language'],array_keys(sb_imprint_fields()))));
    if(is_wp_error($id))wp_die(esc_html($id->get_error_message()),'',['back_link'=>true]);
    sb_saved(admin_url('admin.php?page=smartbeaver-studio&imprint_draft='.$id.'#setup'));
});

function sb_imprint_assistant_fields($assigned){
    if(!current_user_can(get_post_type_object('page')->cap->create_posts))return;
    $form='smartbeaver-ps-imprint-assistant';
    ?>
    <details class="sb-imprint-assistant">
        <summary><strong><?php echo esc_html(sb_i('Impressums-Assistent öffnen','Open legal notice assistant',__('Open legal notice assistant','smartbeaver'))); ?></strong></summary>
        <p><?php echo esc_html(sb_i('Erstellt einen Gutenberg-Entwurf aus deinen Angaben. Prüfe den Text und veröffentliche ihn anschließend im Editor.','Creates a Gutenberg draft from your details. Review the text and publish it in the editor.',__('Creates a Gutenberg draft from your details. Review the text and publish it in the editor.','smartbeaver'))); ?></p>
        <?php if($assigned&&get_post($assigned)): ?>
            <p><?php echo esc_html(sb_i('Dein vorhandenes Impressum bleibt zugeordnet. Du kannst den neuen Entwurf anschließend oben auswählen.','Your current legal notice stays assigned. You can select the new draft above.',__('Your current legal notice stays assigned. You can select the new draft above.','smartbeaver'))); ?></p>
        <?php endif; ?>
        <div class="sb-imprint-fields">
            <?php foreach(sb_imprint_fields() as $name=>[$label,$type,$required,$limit]): ?>
                <label><?php echo esc_html($label); ?>
                    <?php if($type==='textarea'): ?>
                        <textarea form="<?php echo esc_attr($form); ?>" name="<?php echo esc_attr($name); ?>" rows="3" maxlength="<?php echo (int)$limit; ?>" <?php if($required)echo 'required'; ?>></textarea>
                    <?php else: ?>
                        <input form="<?php echo esc_attr($form); ?>" name="<?php echo esc_attr($name); ?>" type="<?php echo esc_attr($type); ?>" maxlength="<?php echo (int)$limit; ?>" <?php if($required)echo 'required'; ?>>
                    <?php endif; ?>
                </label>
            <?php endforeach; ?>
            <label><?php echo esc_html(sb_i('Sprache des Entwurfs','Draft language',__('Draft language','smartbeaver'))); ?>
                <select form="<?php echo esc_attr($form); ?>" name="language">
                    <option value="de" <?php selected(sb_de()); ?>>Deutsch</option>
                    <option value="en" <?php selected(!sb_de()); ?>>English</option>
                </select>
            </label>
        </div>
        <p><button form="<?php echo esc_attr($form); ?>" type="submit" class="button button-primary"><?php echo esc_html(sb_i('Impressumsentwurf erstellen','Create legal notice draft',__('Create legal notice draft','smartbeaver'))); ?></button></p>
    </details>
    <?php
}
