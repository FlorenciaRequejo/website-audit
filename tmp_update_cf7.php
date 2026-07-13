<?php
require_once('C:/laragon/www/aidigital/wp-load.php');
$form_content = '[url* url-web id:url-web placeholder "Enter website URL (e.g., example.com)"]
[email* email-user id:email-user placeholder "Work Email"]
[tel* phone-user id:phone-user placeholder "Phone"]
[text job-title-user id:job-title-user placeholder "Job Title (optional)"]
<div style="margin-top: 15px; text-align: right;">[submit "Audit Now →"]</div>';
update_post_meta(7, '_form', $form_content);
echo "CF7 Updated!";
