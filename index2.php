<?php
// Compatibility with the original project URL.
$query = http_build_query(array_intersect_key($_GET,array_flip(['search','category','sort'])));
header('Location: index.php'.($query!==''?'?'.$query:''),true,302);
exit;
