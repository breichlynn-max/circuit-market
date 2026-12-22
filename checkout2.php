<?php
$id=is_scalar($_GET['id']??null)?(int)$_GET['id']:0;
header('Location: index.php'.($id>0?'?page=product&id='.$id:'?page=cart'),true,302);exit;
