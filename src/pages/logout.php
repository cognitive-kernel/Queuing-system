<?php
declare(strict_types=1);
  if($method!=='POST')abort(405,'روش غیرمجاز');$_SESSION=[];session_regenerate_id(true);redirect(route('home'));
