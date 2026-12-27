<?php
use Modules\Knowledge\Database\Seeders\KnowledgeDemoSeeder;

require __DIR__.'/bootstrap.php';
requireTestDatabase();
$password = getenv('KNW_TEST_PASSWORD');
if (!$password) {
    throw new RuntimeException('Hãy đặt KNW_TEST_PASSWORD trên DB thử.');
}
(new KnowledgeDemoSeeder)->provision($password);
