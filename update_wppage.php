<?php
require_once('C:/laragon/www/aidigital/wp-load.php');

$page_id = 8;
$cf7_id = 7;

$shortcode = '[contact-form-7 id="' . $cf7_id . '" title="Web Audit CF7"]';

// Forzar que el Contact Form 7 no intente enviar el email, evitando el error en Laragon
update_post_meta($cf7_id, '_additional_settings', "skip_mail: on\n");

// Escuchar 'wpcf7submit' permitiendo tanto éxito como fracaso de email para que de todos modos redirija al usuario (salvo error de validación)
$js_redirect = '<script>document.addEventListener("wpcf7submit",function(e){if(e.detail.status==="mail_sent"||e.detail.status==="mail_failed"){var i=e.detail.inputs,u="",m="",t="",p="";for(var j=0;j<i.length;j++){var n=i[j].name.toLowerCase();if(n.indexOf("url")>-1)u=i[j].value;else if(n.indexOf("email")>-1)m=i[j].value;else if(n.indexOf("phone")>-1||n.indexOf("tel")>-1)p=i[j].value;else if(n.indexOf("job")>-1||n.indexOf("title")>-1||n.indexOf("tille")>-1||j===3)t=i[j].value;}window.location.href="http://auditoria.test/?url="+encodeURIComponent(u)+String.fromCharCode(38)+"email="+encodeURIComponent(m)+String.fromCharCode(38)+"jobTitle="+encodeURIComponent(t)+String.fromCharCode(38)+"phone="+encodeURIComponent(p);}},false);</script>';
// Minified CSS to avoid wpautop breaking it
$css = '<style>header,footer,.site-header,.site-footer,.entry-title,.page-title,.entry-header{display:none !important;}body{background-color:#f8fafc !important;}.wpcf7-form{display:flex;flex-direction:column;gap:15px;}.wpcf7 input[type="url"],.wpcf7 input[type="email"],.wpcf7 input[type="tel"],.wpcf7 input[type="text"]{width:100%;border:1px solid #e5e7eb;padding:16px 20px;border-radius:8px;box-shadow:0 4px 6px rgba(0,0,0,0.02);font-size:16px;outline:none;background:white; color: black;}.wpcf7 input[type="submit"]{background:#4f46e5;color:white;border:none;padding:16px 30px;border-radius:8px;font-weight:bold;cursor:pointer;transition:background 0.2s;width:100%;font-size:16px;}.wpcf7 input[type="submit"]:hover{background:#4338ca;}.wpcf7-spinner{display:none !important;}</style>';

$gutenberg_html = '
<!-- wp:group {"align":"full","style":{"spacing":{"padding":{"top":"8vw","bottom":"8vw"}}},"layout":{"type":"constrained","wideSize":"1000px"}} -->
<div class="wp-block-group alignfull" style="padding-top:8vw;padding-bottom:8vw">

<!-- wp:heading {"textAlign":"center","level":1,"style":{"typography":{"fontSize":"3.5rem","fontWeight":"900"}}} -->
<h1 class="wp-block-heading has-text-align-center" style="font-size:3.5rem;font-weight:900">Analyze your website<br><span style="color:#0ea5e9">in seconds</span></h1>
<!-- /wp:heading -->

<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"1.2rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:1.2rem">Get instant PageSpeed scores, SEO analysis, and AI-powered UX/UI insights. No signup required.</p>
<!-- /wp:paragraph -->

<!-- wp:group {"style":{"spacing":{"margin":{"top":"40px"}}},"layout":{"type":"constrained","contentSize":"500px"}} -->
<div class="wp-block-group" style="margin-top:40px">
<!-- wp:html -->
' . $css . $shortcode . $js_redirect . '
<!-- /wp:html -->
</div>
<!-- /wp:group -->

<!-- wp:columns {"align":"wide","style":{"spacing":{"margin":{"top":"60px"}}}} -->
<div class="wp-block-columns alignwide" style="margin-top:60px">
<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"}}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.05);">
<!-- wp:heading {"textAlign":"center","level":3,"style":{"typography":{"fontSize":"1.1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading has-text-align-center" style="font-size:1.1rem;font-weight:700">PageSpeed Score</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"0.9rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:0.9rem">Google Lighthouse performance score with mobile-first testing</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"}}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.05);">
<!-- wp:heading {"textAlign":"center","level":3,"style":{"typography":{"fontSize":"1.1rem","fontWeight":"700"}}} -->
<h3 class="wp-block-heading has-text-align-center" style="font-size:1.1rem;font-weight:700">SEO Essentials</h3>
<!-- /wp:heading -->
<!-- wp:paragraph {"align":"center","style":{"typography":{"fontSize":"0.9rem"},"color":{"text":"#6b7280"}}} -->
<p class="has-text-align-center has-text-color" style="color:#6b7280;font-size:0.9rem">Meta tags, H1 structure, canonical URLs, and Open Graph markers</p>
<!-- /wp:paragraph -->
</div>
<!-- /wp:column -->

<!-- wp:column {"style":{"border":{"radius":"16px"},"spacing":{"padding":{"top":"30px","right":"30px","bottom":"30px","left":"30px"}}},"backgroundColor":"white"} -->
<div class="wp-block-column has-white-background-color has-background" style="border-radius:16px;padding-top:30px;padding-right:30px;padding-bottom:30px;padding-left:30px;box-shadow:0 10px 15px -3px rgba(0,0,0,0.05);">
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

// Asignar el usuario admin para que wp_update_post no elimine las etiquetas <style> y <script>
wp_set_current_user(1);

wp_update_post([
    'ID' => $page_id,
    'post_content' => $gutenberg_html
]);

echo "SUCCESS! Updated Page ID $page_id";
