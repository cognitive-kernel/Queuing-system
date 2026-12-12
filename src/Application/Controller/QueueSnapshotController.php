<?php
declare(strict_types=1);
namespace Queue\Controller;

final class QueueSnapshotController implements Controller
{
    public function render(\Queue\Http\Request $request,string &$title): void
    {
        header('Content-Type: application/json; charset=utf-8');
        header('Cache-Control: no-store');
        session_write_close();
        $token=$_SERVER['HTTP_X_DISPLAY_TOKEN']??'';
        $pdo=null;
        try{
            \rateLimit('display-ip',1800,60);
            $pdo=\db();
            $repository=new \Queue\Repository\DisplayRepository(new \Queue\Infrastructure\Database($pdo));
            $display=$repository->authenticate($token);
            if(!$display){http_response_code(403);echo '{"error":"forbidden"}';exit;}
            \rateLimit('display-token',90,60,(string)$display['id']);
            $cursor=$_GET['cursor']??null;
            if($cursor!==null&&(!is_string($cursor)||!preg_match('/^[0-9]{1,20}$/D',$cursor))){http_response_code(400);echo '{"error":"invalid_cursor"}';exit;}
            $pdo->beginTransaction();
            \query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$display['organization_id']]);
            $display=$repository->authenticate($token);
            if(!$display){$pdo->rollBack();http_response_code(403);echo '{"error":"forbidden"}';exit;}
            $json=json_encode($repository->snapshot($display,$cursor),JSON_THROW_ON_ERROR|JSON_UNESCAPED_UNICODE);
            $pdo->commit();
            echo $json;
        }catch(\Throwable $e){
            if($pdo&&$pdo->inTransaction())$pdo->rollBack();
            $status=$e instanceof \RuntimeException&&(int)$e->getCode()===429?429:503;
            http_response_code($status);echo '{"error":"unavailable"}';
        }
        exit;
    }
}
