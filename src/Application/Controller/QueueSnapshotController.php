<?php
declare(strict_types=1);
namespace Queue\Controller;

final class QueueSnapshotController implements Controller
{
    public function render(\Queue\Http\Request $request,string &$title): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        $token=$_SERVER['HTTP_X_DISPLAY_TOKEN']??'';
        try{
            $repository=new \Queue\Repository\DisplayRepository(new \Queue\Infrastructure\Database(\db()));
            $display=$repository->authenticate($token);
            if(!$display){http_response_code(403);echo '{"error":"forbidden"}';exit;}
            echo json_encode($repository->snapshot($display),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
        }catch(\Throwable $e){http_response_code(503);echo '{"error":"unavailable"}';}
        exit;
    }
}
