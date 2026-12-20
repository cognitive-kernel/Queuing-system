<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$manifestPath=$root.'/docs/M15_FILE_OWNERSHIP.json';
$manifest=json_decode((string)file_get_contents($manifestPath),true,512,JSON_THROW_ON_ERROR);
$composer=json_decode((string)file_get_contents($root.'/composer.json'),true,512,JSON_THROW_ON_ERROR);
if (($composer['autoload']['psr-4']['Queue\\']??null)!=='src/Application/') {
    throw new RuntimeException('Composer Queue\\ PSR-4 root must remain src/Application/.');
}
$entries=array_values(array_filter(
    $manifest['entries']??[],
    static fn(array $entry): bool => ($entry['state']??null)==='namespaced'
        && str_starts_with((string)($entry['path']??''),'src/Application/')
));
if ($entries===[]) {
    throw new RuntimeException('No namespaced application files were found in the ownership manifest.');
}
$checked=0;
foreach ($entries as $entry) {
    $path=(string)$entry['path'];
    if (!preg_match('~^src/Application/(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-]+\\.php$~D',$path)) {
        throw new RuntimeException('Unsafe or invalid PSR-4 source path: '.$path);
    }
    $absolute=$root.'/'.$path;
    if (!is_file($absolute)) {
        throw new RuntimeException('Manifest PSR-4 file is missing: '.$path);
    }
    $relative=substr($path,strlen('src/Application/'),-4);
    $directory=dirname($relative);
    $expected='Queue'.($directory==='.'?'':'\\'.str_replace('/','\\',$directory));
    $source=(string)file_get_contents($absolute);
    if (!preg_match('/^\\s*namespace\\s+([^;]+)\\s*;/m',$source,$match)) {
        throw new RuntimeException('Missing namespace declaration: '.$path);
    }
    $actual=trim($match[1]);
    if ($actual!==$expected) {
        throw new RuntimeException(sprintf(
            'PSR-4 namespace/path mismatch in %s: expected %s, found %s',
            $path,$expected,$actual
        ));
    }
    ++$checked;
}
echo 'PSR-4 namespace/path contract passed for '.$checked.' namespaced application files'.PHP_EOL;
