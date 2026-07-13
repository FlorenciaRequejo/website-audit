<?php
require_once('C:/laragon/www/aidigital/wp-load.php');

$cf7_id = wp_insert_post([
    'post_type' => 'wpcf7_contact_form',
    'post_title' => 'Web Audit CF7',
    'post_status' => 'publish'
]);

$form_content = '[url* url-web id:url-web placeholder "Enter website URL (e.g., example.com)"]
[email email-user id:email-user placeholder "Enter your email address"]
<div style="margin-top: 15px; text-align: right;">[submit "Audit Now →"]</div>';

update_post_meta($cf7_id, '_form', $form_content);
update_post_meta($cf7_id, '_mail', ['active' => true, 'subject' => 'New Audit Request', 'sender' => '[your-name] <[your-email]>', 'body' => "[url-web]\n[email-user]", 'recipient' => 'admin@aidigital.test', 'additional_headers' => '', 'attachments' => '', 'use_html' => false, 'exclude_blank' => false]);
update_post_meta($cf7_id, '_messages', ['mail_sent_ok' => 'Redirecting to your audit...']);
update_post_meta($cf7_id, '_additional_settings', '');
update_post_meta($cf7_id, '_locale', 'en_US');

// Next, create the Page with Gutenberg blocks
$shortcode = '[contact-form-7 id="' . $cf7_id . '" title="Web Audit CF7"]';

$js_redirect = '<script>
document.addEventListener("wpcf7mailsent", function(e){
    var i=e.detail.inputs, u="", m="";
    for(var j=0;j<i.length;j++){
        if("url-web"==i[j].name) u=i[j].value;
        if("email-user"==i[j].name) m=i[j].value;
    }
    window.location.href="http://auditoria.test/?url="+encodeURIComponent(u)+"&email="+encodeURIComponent(m);
}, false);
</script>';

$gutenberg_html = '
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"5vw","bottom":"5vw"}}},"backgroundColor":"luminous-vivid-amber","layout":{"type":"constrained","wideSize":"1000px"}} -->
<div class="wp-block-group alignfull has-luminous-vivid-amber-background-color has-background" style="padding-top:5vw;padding-bottom:5vw">

<!-- wp:heading {"textAlign":"center","level":1,"style":{"typography":{"fontSize":"3.5rem","fontWeight":"900"}}} -->
<h1 class="wp-block-heading has-text-align-center" style="font-size:3.5rem;font-weight:900">Analyze your website<br><span style="color:#0ea5e9">in seconds</span></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"1.2rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:1.2rem">Get instant PageSpeed scores, SEO analysis, and AI-powered UX/UI insights. No signup required.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"margin":{"top":"40px"}}},"layout":{"type":"constrained","contentSize":"500px"}} -->
<div class="wp-block-group" style="margin-top:40px">
<!-- wp:html -->
<style>
.wpcf7-form { display: flex; flex-direction: column; gap: 10px; }
.wpcf7 input[type="url"], .wpcf7 input[type="email"] { width: 100%; border: none; padding: 15px; border-radius: 8px; box-shadow: 0 4px 6px rgba(0,0,0,0.05); }
.wpcf7 input[type="submit"] { background: #4f46e5; color: white; border: none; padding: 15px 30px; border-radius: 8px; font-weight: bold; cursor: pointer; border-radius: 8px; transition: background 0.2s; width: 100%;}
.wpcf7 input[type="submit"]:hover { background: #4338ca; }
</style>
' . $shortcode . $js_redirect . '
<!-- /wp:html -->
</div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"margin":{"top":"60px"}}}} -->
<div class="wp-block-columns alignwide" style="margin-top:60px">
<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"},"blockGap":"10px"}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
<!-- wp:heading {"textAlign":"center","level":3,"style":{"typography":{"fontSize":"1.1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading has-text-align-center" style="font-size:1.1rem;font-weight:700">PageSpeed Score</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"0.9rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:0.9rem">Google Lighthouse performance score with mobile-first testing</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"},"blockGap":"10px"}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
<!-- wp:heading {"textAlign":"center","level":3,"style":{"typography":{"fontSize":"1.1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading has-text-align-center" style="font-size:1.1rem;font-weight:700">SEO Essentials</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"0.9rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:0.9rem">Meta tags, H1 structure, canonical URLs, and Open Graph markers</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"},"blockGap":"10px"}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px; box-shadow: 0 4px 10px rgba(0,0,0,0.05);">
<!-- wp:heading {"textAlign":"center","level":3,"style":{"typography":{"fontSize":"1.1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading has-text-align-center" style="font-size:1.1rem;font-weight:700">AI UX/UI Analysis</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"0.9rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:0.9rem">AI-powered scan of your site\'s structure, hierarchy, and usability</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->
</div>
<!-- /wp:columns -->

</div>
<!-- /wp:group -->
';

$page_id = wp_insert_post([
    'post_type' => 'page',
    'post_title' => 'Website Audit',
    'post_content' => $gutenberg_html,
    'post_status' => 'publish'
]);

update_option('page_on_front', $page_id);
update_option('show_on_front', 'page');

echo "SUCCESS! Created CF7 Form ID $cf7_id and Page ID $page_id";
