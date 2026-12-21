<?php
declare(strict_types=1);

$root = dirname(__DIR__);
$directories = ['src', 'public', 'bin', 'tests'];
$files = [];

foreach ($directories as $directory) {
    $base = $root.'/'.$directory;
    if (!is_dir($base)) {
        continue;
    }
    $iterator = new RecursiveIteratorIterator(
        new RecursiveDirectoryIterator($base, FilesystemIterator::SKIP_DOTS)
    );
    foreach ($iterator as $file) {
        if ($file->isFile() && strtolower($file->getExtension()) === 'php') {
            $files[$file->getPathname()] = $file->getPathname();
        }
    }
}

$codeByFile = [];
foreach ($files as $path) {
    $source = file_get_contents($path);
    if (!is_string($source)) {
        throw new RuntimeException('Unable to read PHP source: '.$path);
    }
    $code = '';
    foreach (token_get_all($source) as $token) {
        if (is_array($token)) {
            if (in_array($token[0], [T_COMMENT, T_DOC_COMMENT, T_CONSTANT_ENCAPSED_STRING, T_ENCAPSED_AND_WHITESPACE, T_INLINE_HTML], true)) {
                $code .= ' ';
            } else {
                $code .= $token[1];
            }
        } else {
            $code .= $token;
        }
    }
    $codeByFile[$path] = $code;
}

$factories = [];
foreach ($codeByFile as $path => $code) {
    if (!str_starts_with($path, $root.'/src/Application/')) {
        continue;
    }
    if (!preg_match('/\\bpublic\\s+static\\s+function\\s+fromCurrentConnection\\s*\\(/', $code)) {
        continue;
    }
    if (!preg_match('/\\bnamespace\\s+([A-Za-z_][A-Za-z0-9_\\\\]*)\\s*;/', $code, $namespaceMatch)) {
        throw new RuntimeException('Database factory file has no explicit namespace: '.$path);
    }
    if (!preg_match('/\\b(?:final\\s+|abstract\\s+)?class\\s+([A-Za-z_][A-Za-z0-9_]*)/', $code, $classMatch)) {
        throw new RuntimeException('Database factory file has no named class: '.$path);
    }
    $factories[] = [
        'path' => $path,
        'class' => $classMatch[1],
        'namespace' => $namespaceMatch[1],
    ];
}

$unused = [];
foreach ($factories as $factory) {
    $class = preg_quote($factory['class'], '/');
    $callPattern = '/(?:\\\\?[A-Za-z_][A-Za-z0-9_]*\\\\)*'.$class.'\\s*::\\s*fromCurrentConnection\\s*\\(/';
    $used = false;
    foreach ($codeByFile as $code) {
        if (preg_match($callPattern, $code)) {
            $used = true;
            break;
        }
    }
    if (!$used) {
        $unused[] = $factory['namespace'].'\\\\'.$factory['class'].' ('.$factory['path'].')';
    }
}

if ($unused !== []) {
    throw new RuntimeException(
        "Unused fromCurrentConnection factories detected; inject Database/Repository explicitly or add a real call site:\\n- ".
        implode("\\n- ", $unused)
    );
}

echo 'Database factory usage scan passed: '.count($factories)." factory method(s) have explicit PHP call sites.\\n";
