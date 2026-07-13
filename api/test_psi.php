<?php
error_reporting(E_ALL);
ini_set('display_errors', 1);

$url = "https://www.googleapis.com/pagespeedonline/v5/runPagespeed?url=http://numeroagency.co.nz&key=AIzaSyCAfaZgANpHYyKKDI6meBdmLF891-2UN-A&strategy=mobile&category=performance";

$c = stream_context_create(['http' => ['timeout' => 45]]);
$res = file_get_contents($url, false, $c);

if ($res === false) {
    print_r(error_get_last());
}
else {
    echo "SUCCESS, Length: " . strlen($res);
}
