<?php
// seed.php
// An application-level script to seed the database with initial users.
// Run from the command line: php seed.php

// This script is safer to re-run as it checks if users already exist.

echo "Seeder script started.\n";

// Require the database connection configuration
// This assumes you have set your DB environment variables
require_once __DIR__ . '/config/db.php';

if (!$db_conn) {
    echo "ERROR: Could not connect to the database. Please check your environment variables and ensure the database is running.\n";
    exit(1);
}

// --- Define Users to Seed ---
// [username, plain_password, full_name, role, email, id_number]
$users_to_seed = [
    ['admin', 'admin123', 'Site Administrator', 'admin', 'admin@example.com', null]
];

// --- Seeding Logic ---
foreach ($users_to_seed as $userData) {
    $username = $userData[0];
    $plain_password = $userData[1];
    $full_name = $userData[2];
    $role = $userData[3];
    $email = $userData[4];
    $id_number = $userData[5];

    // 1. Check if user already exists
    $check_sql = "SELECT user_id FROM users WHERE username = $1 OR email = $2";
    $check_result = pg_query_params($db_conn, $check_sql, [$username, $email]);

    if (pg_num_rows($check_result) > 0) {
        echo "User with username '{$username}' or email '{$email}' already exists. Skipping.\n";
        continue; // Skip to the next user
    }

    // 2. If user does not exist, hash the password
    $password_hash = password_hash($plain_password, PASSWORD_DEFAULT);
    if (!$password_hash) {
        echo "ERROR: Failed to hash password for user '{$username}'.\n";
        continue;
    }

    // 3. Insert the new user into the database
    $insert_sql = "INSERT INTO users (username, password_hash, full_name, role, email, id_number) VALUES ($1, $2, $3, $4, $5, $6)";
    $params = [$username, $password_hash, $full_name, $role, $email, $id_number];
    $insert_result = pg_query_params($db_conn, $insert_sql, $params);

    if ($insert_result) {
        echo "Successfully created user: '{$username}'.\n";
    } else {
        echo "ERROR: Failed to create user '{$username}'. Reason: " . pg_last_error($db_conn) . "\n";
    }
}

echo "Seeder script finished.\n";
?>