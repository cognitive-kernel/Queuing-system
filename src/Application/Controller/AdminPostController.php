<?php
declare(strict_types=1);

namespace Queue\Controller;

use Closure;
use Queue\Infrastructure\Database;
use Queue\Repository\AdministrationRepository;

final class AdminPostController
{
    private ?Database $database = null;

    public function __construct(private readonly Closure $databaseFactory)
    {
    }

    private function database(): Database
    {
        return $this->database ??= ($this->databaseFactory)();
    }

    public function handle(): void
    {
        checkCsrf();
        rateLimit('admin', 60, 3600);

        $action = (string) ($_POST['action'] ?? '');
        if (!in_array($action, ['org', 'manager', 'subscription_refund', 'subscription_attach_authority', 'subscription_retry', 'subscription_plan', 'validity', 'toggle'], true)) {
            abort(400, 'عملیات نامعتبر');
        }

        $subscriptionRecords = null;
        $subscriptionAdmin = null;

        if ($action === 'org') {
            $name = trim((string) ($_POST['name'] ?? ''));
            $slug = strtolower(trim((string) ($_POST['slug'] ?? '')));
            $parent = (int) ($_POST['parent'] ?? 0);
            if (mb_strlen($name) < 2 || mb_strlen($name) > 150 || !preg_match('/^[a-z0-9-]{3,110}$/D', $slug)) {
                abort(422, 'نام یا شناسه نامعتبر');
            }

            $database = $this->database();
            (new \Queue\Service\SiteAdministrationService($database, new AdministrationRepository($database)))->createOrganization($name, $slug, $parent);
        } elseif ($action === 'manager') {
            $name = trim((string) ($_POST['username'] ?? ''));
            $first = trim((string) ($_POST['first'] ?? ''));
            $last = trim((string) ($_POST['last'] ?? ''));
            $pass = (string) ($_POST['password'] ?? '');
            $org = (int) ($_POST['org'] ?? 0);
            if (!preg_match('/^[a-zA-Z0-9_.-]{4,80}$/D', $name) || mb_strlen($first) < 2 || mb_strlen($last) < 2 || mb_strlen($first) > 90 || mb_strlen($last) > 90 || strlen($pass) < 12 || strlen($pass) > 72) {
                abort(422, 'اطلاعات مدیر نامعتبر');
            }

            $database = $this->database();
            (new \Queue\Service\SiteAdministrationService($database, new AdministrationRepository($database)))->createManager($name, $first, $last, $pass, $org);
        } elseif ($action === 'subscription_refund') {
            $database = $this->database();
            ($subscriptionAdmin ??= new \Queue\Service\SubscriptionAdministrationService($database))->recordRefund($_POST);
        } elseif ($action === 'subscription_attach_authority') {
            $database = $this->database();
            ($subscriptionAdmin ??= new \Queue\Service\SubscriptionAdministrationService($database))->attachAuthority($_POST);
        } elseif ($action === 'subscription_retry') {
            $id = filter_var($_POST['payment_id'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$id) {
                abort(422, 'شناسه نامعتبر');
            }

            $database = $this->database();
            try {
                $ok = ($subscriptionAdmin ??= new \Queue\Service\SubscriptionAdministrationService($database))->retryPayment($id);
            } catch (\Throwable $e) {
                $ok = false;
            }
            audit('subscription.retry', null, ['payment_id' => $id, 'confirmed' => $ok]);
            flash($ok ? 'ok' : 'error', $ok ? 'پرداخت تأیید شد.' : 'پرداخت هنوز نیازمند بررسی است.');
            redirect(route('admin'));
        } elseif ($action === 'subscription_plan') {
            $database = $this->database();
            $subscriptionRecords = new \Queue\Repository\SubscriptionRecordsRepository($database);
            $subscriptionRecords->savePlan($_POST);
        } elseif ($action === 'validity') {
            $org = filter_var($_POST['org'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$org) {
                abort(422, 'شناسه مجموعه نامعتبر');
            }

            (new \Queue\Repository\OrganizationDirectoryRepository($this->database()))->saveValidity($org, $_POST);
        } elseif ($action === 'toggle') {
            $org = filter_var($_POST['org'] ?? null, FILTER_VALIDATE_INT, ['options' => ['min_range' => 1]]);
            if (!$org) {
                abort(422, 'شناسه مجموعه نامعتبر');
            }

            $database = $this->database();
            (new \Queue\Service\SiteAdministrationService($database, new AdministrationRepository($database)))->toggleOrganization($org);
        }

        flash('ok', 'تغییرات ثبت شد.');
        redirect(route('admin'));
    }
}
