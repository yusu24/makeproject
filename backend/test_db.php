<?php
$passwords = ['', 'root', 'fingerspot', 'rootroot', 'password', 'admin', 'Aku240696@', 'fingersp0t', '123456', 'root123', 'fingerspot personnel', 'makeproject', 'needleproject', 'Fingerspot123'];
foreach ($passwords as $pwd) {
    try {
        $pdo = new PDO('mysql:host=127.0.0.1;port=3309', 'root', $pwd);
        echo "SUCCESS: password is '$pwd'\n";
        exit(0);
    } catch (Exception $e) {
        // echo "Failed: $pwd - " . $e->getMessage() . "\n";
    }
}
echo "FAILED: No password matched\n";
exit(1);
