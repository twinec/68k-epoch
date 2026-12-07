<?php
// Image proxying is intentionally disabled until a safe, host-restricted
// implementation is available. The vintage reader does not depend on it.
http_response_code(410);
header('Content-Type: text/plain; charset=utf-8');
echo 'Image proxying is temporarily unavailable.';
