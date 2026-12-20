<?php
declare(strict_types=1);

namespace Queue\\Controller;

use Queue\\Http\\Request;
use Queue\\Infrastructure\\Database;
use Queue\\Repository\\DirectoryRepository;

final class HomeController implements Controller
{
    public function __construct(private readonly Database $database) {}

    public function render(Request $request, string &$title): void
    {
        $title = 'مجموعه‌ها';
        $organizations = (new DirectoryRepository($this->database))->publicOrganizations();
        require dirname(__DIR__, 2) . '/views/home.php';
    }
}
