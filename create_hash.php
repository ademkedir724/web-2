<?php
// create_hash.php
// A simple helper script to generate a password hash for a given password.
// Run from the command line: php create_hash.php

$password_to_hash = 'pass123';
$hash = password_hash($password_to_hash, PASSWORD_DEFAULT);

echo "--------------------------------------------------\n";
echo "Password Hash Generator\n";
echo "--------------------------------------------------\n";
echo "Password to hash: " . $password_to_hash . "\n";
echo "Generated Hash:   " . $hash . "\n";
echo "--------------------------------------------------\n";
echo "Copy the generated hash and paste it into the seed.sql file.\n";
?>
