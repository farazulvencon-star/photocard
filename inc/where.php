<?php
/* ডেটাবেজের তথ্যের ফাইল কোথায়। public_html-এর বাইরে থাকলে GitHub থেকে নতুন ডিপ্লয়ে মুছে যায় না, তাই সেটিই আগে দেখা হয়। */
return [dirname(__DIR__, 2) . '/photocard-config.php', __DIR__ . '/config.php'];
