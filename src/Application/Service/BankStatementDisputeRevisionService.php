<?php
declare(strict_types=1);

namespace Queue\Service;

use Queue\Infrastructure\Database;
use Throwable;

/**
 * Reopens a manual statement-dispute decision without destroying its history.
 * The previous decision is copied to an append-only revision ledger first.
 */
final class BankStatementDisputeRevisionService
{
    public function __construct(private readonly Database $db) {}

    public function reopen(int $org,int $lineId,string $reason,string $evidence): array
    {
        $manager=\requireManage($org,$this->db);
        $reason=trim($reason);
        $evidence=trim($evidence);
        if($lineId<1 || $reason==='' || strlen($reason)>500 || !preg_match('//u',$reason)
            || $evidence==='' || strlen($evidence)>128 || !preg_match('//u',$evidence)) {
            \abort(422,'اطلاعات بازگشایی تصمیم مغایرت معتبر نیست.');
        }

        $pdo=$this->db->connection();
        $pdo->beginTransaction();
        try {
            if($this->db->query('SELECT id FROM organizations WHERE id=? FOR UPDATE',[$org])->fetchColumn()===false)
                \abort(404,'واحد وجود ندارد.');
            $decision=$this->db->query(
                "SELECT d.id,d.statement_line_id,d.decision,d.receipt_id,d.payment_intent_id,d.refund_obligation_id,
                        d.reason,d.evidence_reference,d.decided_by,d.decided_at
                 FROM reception_statement_dispute_decisions d
                 JOIN reception_statement_lines x ON x.id=d.statement_line_id
                 JOIN reception_statement_imports i ON i.id=x.import_id
                 JOIN reception_payment_accounts a ON a.id=x.account_id
                 WHERE d.statement_line_id=? AND i.organization_id=? AND a.organization_id=? FOR UPDATE",
                [$lineId,$org,$org]
            )->fetch();
            if(!$decision) \abort(404,'تصمیم مغایرت متعلق به این واحد نیست یا قبلاً باز شده است.');
            $this->db->query(
                'INSERT INTO reception_statement_dispute_revisions
                 (statement_line_id,previous_decision_id,previous_decision,previous_receipt_id,
                  previous_payment_intent_id,previous_refund_obligation_id,previous_reason,previous_evidence_reference,
                  previous_decided_by,previous_decided_at,reopen_reason,reopen_evidence_reference,reopened_by,reopened_at)
                 VALUES(?,?,?,?,?,?,?,?,?,?,?,?,?,?)',
                [$lineId,(int)$decision['id'],$decision['decision'],$decision['receipt_id'],
                 $decision['payment_intent_id'],$decision['refund_obligation_id'],$decision['reason'],$decision['evidence_reference'],
                 (int)$decision['decided_by'],$decision['decided_at'],$reason,$evidence,
                 (int)$manager['id'],gmdate('Y-m-d H:i:s')]
            );
            $revisionId=(int)$pdo->lastInsertId();
            $this->db->query('DELETE FROM reception_statement_dispute_decisions WHERE id=?',[(int)$decision['id']]);
            \audit('reception.statement_dispute_reopened',$org,[
                'statement_line_id'=>$lineId,'revision_id'=>$revisionId,
                'previous_decision_id'=>(int)$decision['id'],'previous_decision'=>$decision['decision'],
                'previous_receipt_id'=>$decision['receipt_id'],
                'previous_payment_intent_id'=>$decision['payment_intent_id'],
                'previous_refund_obligation_id'=>$decision['refund_obligation_id']
            ],$this->db);
            $pdo->commit();
            return ['revision_id'=>$revisionId,'statement_line_id'=>$lineId];
        } catch(Throwable $error) {
            if($pdo->inTransaction()) $pdo->rollBack();
            throw $error;
        }
    }
}
