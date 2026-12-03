<?php

echo "PHP cURL extension: ";

if (extension_loaded('curl')) {
    echo "ENABLED";
} else {
    echo "NOT ENABLED";
}

echo "<br>";

echo "OpenSSL extension: ";

echo extension_loaded('openssl')
    ? "ENABLED"
    : "NOT ENABLED";