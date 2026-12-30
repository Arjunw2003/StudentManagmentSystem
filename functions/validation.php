<?php

// Check whether a field is empty
function validateRequired($value)
{
    return trim((string) $value) !== "";
}

// Validate email format
function validateEmail($email)
{
    return filter_var($email, FILTER_VALIDATE_EMAIL) !== false;
}

// Password must contain at least 8 characters
function validatePassword($password)
{
    return strlen($password) >= 8;
}

// Validate Indian phone number
function validatePhone($phone)
{
    return preg_match('/^(?:\+91[- ]?)?[0-9]{10}$/', $phone) === 1;
}

// Validate name (supports English and Unicode letters)
function validateName($name)
{
    return preg_match("/^[\p{L}\p{M} .'-]{2,100}$/u", trim($name)) === 1;
}

// Validate gender
function validateGender($gender)
{
    return in_array($gender, ["Male", "Female", "Other"], true);
}

// Validate status
function validateStatus($status)
{
    return in_array($status, ["Active", "Inactive"], true);
}

// Validate positive integer
function validatePositiveInteger($value)
{
    return filter_var(
        $value,
        FILTER_VALIDATE_INT,
        ["options" => ["min_range" => 1]]
    ) !== false;
}

// Validate date format and prevent future dates
function validateDate($date)
{
    $dateObject = DateTime::createFromFormat("!Y-m-d", $date);

    return $dateObject &&
        $dateObject->format("Y-m-d") === $date &&
        $date <= date("Y-m-d");
}

?>