<?php
/**
 * config/db.php
 * 
 * Database Connection Layer
 * 
 * This script establishes a connection to the PostgreSQL database.
 * It uses environment variables to keep credentials secure and separate from the codebase.
 * It enforces an SSL connection, which is required by modern cloud database providers like Neon.
 * 
 * INSTRUCTIONS FOR USE:
 * 1. Make sure this file is located OUTSIDE the 'public/' directory.
 * 2. Set the following environment variables on your server:
 *    - DB_HOST: Your database host (e.g., from your Neon dashboard)
 *    - DB_PORT: Your database port (usually 5432)
 *    - DB_NAME: Your database name
 *    - DB_USER: Your database username
 *    - DB_PASS: Your database password
 */

// --- Database Credentials ---
// It is a critical security best practice to load credentials from environment
// variables rather than hardcoding them in the file.
$host = getenv('DB_HOST');
$port = getenv('DB_PORT');
$dbname = getenv('DB_NAME');
$user = getenv('DB_USER');
$password = getenv('DB_PASS');

// --- Connection String ---
// A PostgreSQL connection string (DSN) is built.
// 'sslmode=require' is non-negotiable for remote databases to ensure data is encrypted in transit.
$dsn = "host={$host} port={$port} dbname={$dbname} user={$user} password={$password} sslmode=require";

// --- Establish Connection ---
// pg_connect() attempts to open a connection.
// The '@' symbol suppresses the default PHP warning on failure, allowing us to handle the error gracefully.
$db_conn = @pg_connect($dsn);

// --- Error Handling ---
// If the connection fails, the script must terminate immediately to prevent
// further execution and potential information leaks.
if (!$db_conn) {
    // In a development environment, you might show a detailed error.
    // In production, a generic message is more secure.
    error_log("Database connection failed: " . pg_last_error()); // Log the actual error for the developer.
    http_response_code(500); // Set a generic server error status.
    die("Error: Unable to connect to the database. Please try again later."); // Show a generic message to the user.
}

// If the script reaches this point, the connection was successful.
// The $db_conn variable can now be used in other scripts that include this file.
// Example of how to use it later:
// require_once __DIR__ . '/../config/db.php';
// $result = pg_query($db_conn, "SELECT * FROM users;");
