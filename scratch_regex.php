<?php
$html = '<div id="main" class="container">hello <a href="#" data-test="123" class="link">world</a></div><svg><path d="..."/></svg><header id="hdr">top</header>';
$clean = preg_replace([
            '/<svg[\s\S]*?<\/svg>/i',
            '/<header[\s\S]*?<\/header>/i',
            '/\s+(class|id|style|data-[a-zA-Z0-9\-]+)=["\'][^"\']*["\']/i',
            '/\s+/'
        ], ["", "", "", " "], $html);
echo trim($clean);
