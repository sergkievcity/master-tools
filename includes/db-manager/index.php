<?php
// phpcs:ignore PluginCheck.CodeAnalysis.DirectFileAccessDetection.missing_direct_file_access_protection -- intentional 403 fallback for direct HTTP requests; ABSPATH is never defined here by design.
http_response_code(403);
exit;
