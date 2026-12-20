<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Http\\Request;
use Queue\\Infrastructure\\Database;
use Queue\\Repository\\DirectoryRepository;

final class UsersController implements Controller
{
    public function __construct(private readonly \\Closure $databaseFactory) {}

    public function render(Request $request, string &$title): void
    {
        $admin = \\superadmin();
        $directory = new DirectoryRepository(($this->databaseFactory)());
        $title = 'مدیریت کاربران';

        if ($request->method === 'POST') {
            \\rateLimit('users-admin', 30, 600);
            $id = (int) ($_POST['id'] ?? 0);
            $target = $directory->directoryUser($id);
            if (!$target || $target['is_superadmin'] || $id === (int) $admin['id']) {
                \\abort(403, 'تغییر این حساب مجاز نیست.');
            }
            $directory->toggleDirectoryUser($id);
            \\audit('user.toggled', null, ['user_id' => $id]);
            \\flash('ok', 'وضعیت حساب تغییر کرد.');
            \\redirect(\\route('users'));
        }

        $offset = max(0, min(100000, (int) ($_GET['offset'] ?? 0)));
        $users = $directory->userDirectory($offset);
        require dirname(__DIR__, 2) . '/views/users.php';
    }
}
