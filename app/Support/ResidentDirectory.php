<?php
declare(strict_types=1);

// Masterlist residents and accounts awaiting linkage, with one row per linked person.
function resident_directory_sql(): string
{
    return "SELECT m.id master_id,m.resident_code,r.id account_id,m.full_name,m.address,m.purok,
        COALESCE(m.email,r.email,'') email,COALESCE(m.contact_number,r.phone,'') phone,
        r.profile_photo,r.is_active account_active,m.residency_status,
        m.verification_status,m.created_at
        FROM resident_masterlist m LEFT JOIN residents r ON r.id=m.account_id
        UNION ALL
        SELECT NULL,CONCAT('ACCOUNT-',r.id),r.id,r.full_name,r.address,r.purok,r.email,r.phone,
        r.profile_photo,r.is_active,IF(r.is_active=1,'active','inactive'),
        IF(r.is_verified=1,'verified','pending'),r.created_at
        FROM residents r WHERE NOT EXISTS (SELECT 1 FROM resident_masterlist m WHERE m.account_id=r.id)";
}

function resident_directory_summary(): array
{
    return Database::fetchOne("SELECT COUNT(*) total,
        COALESCE(SUM(residency_status='active'),0) active,
        COALESCE(SUM(verification_status='verified'),0) verified,
        COALESCE(SUM(account_id IS NOT NULL),0) online_accounts,
        COALESCE(SUM(created_at >= DATE_FORMAT(CURDATE(),'%Y-%m-01')),0) new_this_month
        FROM (".resident_directory_sql().") directory");
}
