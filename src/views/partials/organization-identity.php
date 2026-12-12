<?php
declare(strict_types=1);
  echo '<div class="two-col"><div class="panel"><h2>نام و مشخصات</h2><form method="post">'.csrfField().'<input type="hidden" name="action" value="profile"><label>نام نمایشی<input name="name" value="'.esc($o['name']).'" required></label><label>توضیحات<textarea name="description">'.esc($o['description']).'</textarea></label><button class="btn">ذخیره</button></form></div><div class="panel"><h2>لوگوی اختصاصی</h2>';
  if($o['logo_path'])echo '<img class="logo" src="'.esc(assetUrl($o['logo_path'])).'" alt="لوگو">';
  echo '<form method="post" enctype="multipart/form-data">'.csrfField().'<input type="hidden" name="action" value="logo"><label>PNG / JPG / WebP<input type="file" name="logo" accept=".png,.jpg,.jpeg,.webp" required></label><button class="btn">آپلود لوگو</button></form></div></div>';
