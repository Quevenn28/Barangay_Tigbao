<?php
declare(strict_types=1);

function notify_request_staff(int $id, string $title, string $message): void
{
    foreach (["treasurer", "secretary"] as $role) {
        Database::query("INSERT INTO staff_notifications(role,request_id,title,message) VALUES(?,?,?,?)", [$role, $id, $title, $message]);
    }
}

function certificate_can_prepare(array $r): bool
{
    return in_array(($r["payment_method"] ?? "cash"), ["cash", "simulated_qr"], true) && payment_cleared($r);
}
