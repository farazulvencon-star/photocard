<?php
/* পুরো ডেটাবেজের ব্যাকআপ একটি .sql ফাইলে। ফেরাতে: phpMyAdmin > ডেটাবেজ > Import */
function dump_db(): void {
  @set_time_limit(300); session_write_close(); $p = db(); header('Content-Type: application/sql; charset=utf-8'); header('Content-Disposition: attachment; filename="photocard-backup-' . date('Y-m-d-Hi') . '.sql"');
  echo "-- ডেটাবেজ ব্যাকআপ, " . now() . "\n-- এতে গ্রাহকদের তথ্য ও পাসওয়ার্ডের হ্যাশ আছে। কারও সঙ্গে শেয়ার করবেন না।\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n";
  $p->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ'); $p->beginTransaction();
  foreach ($p->query("SHOW FULL TABLES WHERE Table_type = 'BASE TABLE'")->fetchAll(PDO::FETCH_NUM) as [$t]) { $c = $p->query("SHOW CREATE TABLE `$t`")->fetch(PDO::FETCH_NUM)[1]; echo "DROP TABLE IF EXISTS `$t`;\n$c;\n"; $s = $p->query("SELECT * FROM `$t`"); $n = 0;
    while ($r = $s->fetch(PDO::FETCH_NUM)) { echo $n % 50 ? ",\n" : ($n ? ";\n" : '') . "INSERT INTO `$t` VALUES\n"; echo '(' . implode(',', array_map(fn($v) => $v === null ? 'NULL' : $p->quote((string)$v), $r)) . ')'; $n++; } echo $n ? ";\n\n" : "\n"; }
  $p->commit(); echo "SET FOREIGN_KEY_CHECKS = 1;\n-- শেষ\n";
}
