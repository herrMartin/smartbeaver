<?php
namespace PortfolioStudio;
defined('ABSPATH') || exit;

function sb_contact_has_other_form($page){
    if(has_block('generateblocks-pro/form-render',$page))return true;
    $binding=form_binding();
    return forms_available()&&!empty($binding['form'])&&(int)$binding['page']===(int)$page->ID;
}

// Only the assigned Contact page can receive the built-in form submissions.
function sb_starter_form_enabled($id){
    if(!$id||((int)$id!==(int)(pages()['contact']??0)))return false;
    if(get_post_meta($id,'_ps_starter',true)!=='contact'&&!get_post_meta($id,'_ps_contact_form',true)&&!sb_turnstile_settings()['form'])return false;
    $page=get_post($id);
    return $page && $page->post_type==='page' && $page->post_status==='publish' && $page->post_password===''
        && !sb_contact_has_other_form($page);
}

function sb_starter_form(){
    $de=sb_de();
    $messages=[
        'sent'=>$de?'Danke, deine Nachricht wurde gesendet.':'Thank you. Your message has been sent.',
        'wait'=>$de?'Bitte warte einen Moment vor der nächsten Nachricht.':'Please wait a moment before sending another message.',
        'invalid'=>$de?'Prüfe deine E-Mail-Adresse und den Nachrichtentext.':'Check your email address and message.',
        'failed'=>$de?'Die Nachricht konnte nicht gesendet werden. Bitte versuche es später erneut.':'Your message could not be sent. Please try again later.',
        'challenge'=>$de?'Bestätige die Spam-Prüfung und sende die Nachricht erneut.':'Complete the spam check and send your message again.',
    ];
    // phpcs:ignore WordPress.Security.NonceVerification.Recommended -- Read-only status, limited to the translated messages above.
    $status=sanitize_key(wp_unslash($_GET['sb_message']??''));
    ?>
    <form class="hs-form sb-starter-contact" id="sb-contact" method="post" action="<?php echo esc_url(admin_url('admin-post.php')); ?>">
        <?php if(is_string($status)&&isset($messages[$status]))echo '<p role="status">'.esc_html($messages[$status]).'</p>'; ?>
        <input type="hidden" name="action" value="ps_starter_message">
        <?php wp_nonce_field('ps_starter_message_'.get_the_ID(),'sb_token',false); ?>
        <label hidden>Leave empty <input name="sb_company" autocomplete="off" tabindex="-1"></label>
        <label><?php echo $de?'E-Mail-Adresse':'Email address'; ?>
            <input name="sb_email" type="email" autocomplete="email" required maxlength="254">
        </label>
        <label><?php echo $de?'Nachricht':'Message'; ?>
            <textarea name="sb_text" rows="7" required maxlength="5000"></textarea>
        </label>
        <?php if($privacy=contact_privacy_url()): ?>
            <a href="<?php echo esc_url($privacy); ?>"><?php echo $de?'Datenschutz':'Privacy'; ?></a>
        <?php endif; ?>
        <?php sb_turnstile_render(); ?>
        <button type="submit"><?php echo $de?'Senden':'Send'; ?> ↗</button>
    </form>
    <?php
}

function sb_starter_send($id,$fields=null){
    $fields??=wp_unslash($_POST);
    if(!sb_starter_form_enabled($id)||!is_string($fields['sb_token']??null)
        ||!wp_verify_nonce($fields['sb_token'],'ps_starter_message_'.$id)
        ||($fields['sb_company']??'')!==''||!is_string($fields['sb_email']??null)
        ||!is_string($fields['sb_text']??null))return 'invalid';
    $email=trim($fields['sb_email']);
    $message=sanitize_textarea_field($fields['sb_text']);
    if(strlen($email)>254||!is_email($email)||preg_match('/[\r\n]/',$email)||$message===''
        ||strlen($message)>20000||preg_match('/^.{5001}/su',$message))return 'invalid';
    $recipient=sb_turnstile_settings()['recipient']?:get_option('admin_email');
    if(!is_email($recipient))return 'failed';
    $limit='ps_message_'.wp_hash(sanitize_text_field(wp_unslash($_SERVER['REMOTE_ADDR']??'')));
    if(get_transient($limit))return 'wait';
    if(!sb_turnstile_verified($fields['cf-turnstile-response']??null))return 'challenge';
    set_transient($limit,1,MINUTE_IN_SECONDS);
    $subject=sb_de()?'Neue Nachricht über das Kontaktformular':'New contact form message';
    $sent=wp_mail($recipient,$subject,$email."\n\n".$message,['Reply-To: '.$email,'Content-Type: text/plain; charset=UTF-8']);
    return $sent?'sent':'failed';
}

function sb_starter_receive(){
    $id=pages()['contact']??0;
    if(sanitize_text_field(wp_unslash($_SERVER['REQUEST_METHOD']??''))!=='POST'||!sb_starter_form_enabled($id))wp_die('Invalid request','',['response'=>400]);
    $status=sb_starter_send($id);
    wp_safe_redirect(add_query_arg('sb_message',$status,get_permalink($id)).'#sb-contact',303);
    exit;
}
add_action('admin_post_nopriv_ps_starter_message',__NAMESPACE__.'\sb_starter_receive');
add_action('admin_post_ps_starter_message',__NAMESPACE__.'\sb_starter_receive');
