<?php
declare(strict_types=1);

$root=dirname(__DIR__);
$audit=file_get_contents($root.'/src/core/audit.php');
$import=file_get_contents($root.'/src/Application/Service/BankStatementImportService.php');
$dispute=file_get_contents($root.'/src/Application/Service/BankStatementDisputeService.php');

foreach(['audit','BankStatementImportService','BankStatementDisputeService'] as $name){
    $source=match($name){
        'audit'=>$audit,
        'BankStatementImportService'=>$import,
        default=>$dispute,
    };
    if(!is_string($source)) throw new RuntimeException($name.' source is missing');
}
if(!str_contains($audit,'?\\Queue\\Infrastructure\\Database $database = null')
    || !str_contains($audit,'currentUser($database)')
    || !str_contains($audit,'$database->query(')
    || !str_contains($audit,'query(')){
    throw new RuntimeException('Audit must accept the request Database and retain the legacy fallback');
}
foreach(['BankStatementImportService'=>$import,'BankStatementDisputeService'=>$dispute] as $name=>$source){
    if(substr_count($source,'\\requireManage($org,$this->db)')!==2
        || preg_match('/\\\\requireManage\\(\\$org\\)/',$source)){
        throw new RuntimeException($name.' must pass its request Database to both authorization checks');
    }
    if(!str_contains($source,'],$this->db);')){
        throw new RuntimeException($name.' must append audit records using the same Database instance');
    }
}
echo "M10/M16 bank reconciliation guards and audit use the injected Database\n";
