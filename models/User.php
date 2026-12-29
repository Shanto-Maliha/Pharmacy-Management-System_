<?php
require_once __DIR__ . '/dbconn.php';

function userQueryRow($sql, $types, $params)
{
    $conn = connect();
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new RuntimeException(mysqli_error($conn));
    }

    $arguments = [$stmt, $types];
    foreach ($params as &$param) {
        $arguments[] = &$param;
    }
    unset($param);

    if (!call_user_func_array('mysqli_stmt_bind_param', $arguments) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException($error);
    }

    $result = mysqli_stmt_get_result($stmt);
    if (!$result) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException($error);
    }

    $row = mysqli_fetch_assoc($result);
    mysqli_stmt_close($stmt);
    return $row ?: null;
}

function userExecute($sql, $types, $params)
{
    $conn = connect();
    $stmt = mysqli_prepare($conn, $sql);
    if (!$stmt) {
        throw new RuntimeException(mysqli_error($conn));
    }

    $arguments = [$stmt, $types];
    foreach ($params as &$param) {
        $arguments[] = &$param;
    }
    unset($param);

    if (!call_user_func_array('mysqli_stmt_bind_param', $arguments) || !mysqli_stmt_execute($stmt)) {
        $error = mysqli_stmt_error($stmt);
        mysqli_stmt_close($stmt);
        throw new RuntimeException($error);
    }

    $affectedRows = mysqli_stmt_affected_rows($stmt);
    mysqli_stmt_close($stmt);
    return $affectedRows;
}

function registerUser($fullname, $email, $username, $password)
{
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Could not secure the account password.');
    }

    return userExecute(
        "INSERT INTO users (fullname, email, username, password) VALUES (?, ?, ?, ?)",
        'ssss',
        [$fullname, $email, $username, $passwordHash]
    ) === 1;
}

function userExists($email, $username)
{
    return userQueryRow(
        "SELECT id FROM users WHERE email = ? OR username = ? LIMIT 1",
        'ss',
        [$email, $username]
    ) !== null;
}

function emailExists($email)
{
    return userQueryRow("SELECT id FROM users WHERE email = ? LIMIT 1", 's', [$email]) !== null;
}

function usernameExists($username)
{
    return userQueryRow("SELECT id FROM users WHERE username = ? LIMIT 1", 's', [$username]) !== null;
}

function getUsers()
{
    $result = mysqli_query(
        connect(),
        "SELECT id, fullname, email, username, role, is_active, created_at FROM users ORDER BY id DESC"
    );
    if (!$result) {
        throw new RuntimeException(mysqli_error(connect()));
    }
    return $result;
}

function getUser($username)
{
    return userQueryRow(
        "SELECT id, fullname, email, username, role, phone, address, is_active, created_at
         FROM users WHERE username = ?",
        's',
        [$username]
    );
}

function updateUser($oldUsername, $fullname, $email, $username, $password = '')
{
    if ($password !== '') {
        $passwordHash = password_hash($password, PASSWORD_DEFAULT);
        if ($passwordHash === false) {
            throw new RuntimeException('Could not secure the account password.');
        }
        return userExecute(
            "UPDATE users SET fullname = ?, email = ?, username = ?, password = ? WHERE username = ?",
            'sssss',
            [$fullname, $email, $username, $passwordHash, $oldUsername]
        ) >= 0;
    }

    return userExecute(
        "UPDATE users SET fullname = ?, email = ?, username = ? WHERE username = ?",
        'ssss',
        [$fullname, $email, $username, $oldUsername]
    ) >= 0;
}

function loginUser($username, $password)
{
    $user = userQueryRow(
        "SELECT id, fullname, email, username, password, role, phone, address, is_active
         FROM users WHERE username = ? LIMIT 1",
        's',
        [$username]
    );
    if (!$user || !(int) $user['is_active']) {
        return false;
    }

    $passwordInfo = password_get_info($user['password']);
    if ($passwordInfo['algo'] !== null) {
        $passwordValid = password_verify($password, $user['password']);
    } else {
        $passwordValid = hash_equals($user['password'], $password);
        if ($passwordValid) {
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            if ($passwordHash === false) {
                throw new RuntimeException('Could not secure the account password.');
            }
            userExecute("UPDATE users SET password = ? WHERE id = ?", 'si', [$passwordHash, $user['id']]);
        }
    }

    if (!$passwordValid || !in_array($user['role'], ['admin', 'customer'], true)) {
        return false;
    }

    unset($user['password'], $user['is_active']);
    return $user;
}

function getUserEmail($username)
{
    $user = userQueryRow("SELECT email FROM users WHERE username = ?", 's', [$username]);
    return $user ? $user['email'] : null;
}

function getUserFullname($username)
{
    $user = userQueryRow("SELECT fullname FROM users WHERE username = ?", 's', [$username]);
    if (!$user) {
        throw new RuntimeException('User account not found.');
    }
    return $user['fullname'];
}

function updatePassword($username, $password)
{
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Could not secure the account password.');
    }
    return userExecute(
        "UPDATE users SET password = ? WHERE username = ? AND role = 'customer'",
        'ss',
        [$passwordHash, $username]
    ) === 1;
}

function resetCustomerPassword($userId, $password)
{
    $passwordHash = password_hash($password, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Could not secure the account password.');
    }

    return userExecute(
        "UPDATE users SET password = ? WHERE id = ? AND role = 'customer'",
        'si',
        [$passwordHash, $userId]
    ) === 1;
}

function deleteUser($username)
{
    return userExecute("UPDATE users SET is_active = 0 WHERE username = ? AND role = 'customer'", 's', [
        $username
    ]) > 0;
}

function updateCustomerProfile($username, $fullname, $email, $phone, $address)
{
    return userExecute(
        "UPDATE users SET fullname = ?, email = ?, phone = ?, address = ? WHERE username = ? AND role = 'customer'",
        'sssss',
        [$fullname, $email, $phone, $address, $username]
    ) >= 0;
}

function updateUserPasswordWithCurrent($username, $currentPassword, $newPassword)
{
    $user = userQueryRow("SELECT id, password FROM users WHERE username = ?", 's', [$username]);
    if (!$user) {
        return false;
    }

    $passwordInfo = password_get_info($user['password']);
    $valid = $passwordInfo['algo'] !== null
        ? password_verify($currentPassword, $user['password'])
        : hash_equals($user['password'], $currentPassword);
    if (!$valid) {
        return false;
    }

    $passwordHash = password_hash($newPassword, PASSWORD_DEFAULT);
    if ($passwordHash === false) {
        throw new RuntimeException('Could not secure the account password.');
    }
    return userExecute("UPDATE users SET password = ? WHERE id = ?", 'si', [$passwordHash, $user['id']]) === 1;
}
