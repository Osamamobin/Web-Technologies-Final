<?php
function connectDB()
{
    mysqli_report(MYSQLI_REPORT_OFF);
    $conn = mysqli_connect(DB_HOST, DB_USER, DB_PASS, DB_NAME);

    if (!$conn) {
        error_log('CarePoint database connection failed: ' . mysqli_connect_error());
        return false;
    }

    if (!mysqli_set_charset($conn, 'utf8mb4')) {
        error_log('CarePoint could not set utf8mb4: ' . mysqli_error($conn));
        mysqli_close($conn);
        return false;
    }

    return $conn;
}

function databaseTableExists($conn, string $tableName): bool
{
    $sql = 'SELECT COUNT(*) AS total FROM information_schema.tables WHERE table_schema = DATABASE() AND table_name = ?';
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        return false;
    }

    mysqli_stmt_bind_param($stmt, 's', $tableName);
    $ok = mysqli_stmt_execute($stmt);
    $result = $ok ? mysqli_stmt_get_result($stmt) : false;
    $row = $result ? mysqli_fetch_assoc($result) : null;
    mysqli_stmt_close($stmt);

    return $row && (int)$row['total'] > 0;
}

function databaseSchemaReady($conn): bool
{
    return databaseTableExists($conn, 'users') && databaseTableExists($conn, 'departments');
}
