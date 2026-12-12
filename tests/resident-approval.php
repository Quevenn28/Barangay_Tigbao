<?php
// CLI-only integration checks. Database fixtures are rolled back.
if (PHP_SAPI !== 'cli') {
    http_response_code(404);
    exit;
}
require __DIR__ . '/../app/bootstrap.php';
function approval_check(bool $condition, string $message): void
{
    if (!$condition) throw new RuntimeException($message);
}
$input = [
    'first_name' => 'Test',
    'middle_name' => '',
    'last_name' => 'Applicant',
    'birthdate' => '2000-01-01',
    'place_of_birth' => 'Libagon',
    'gender' => 'Female',
    'civil_status' => 'Single',
    'religion' => '',
    'purok' => 'Purok 1',
    'phone' => '09123456789',
    'email' => 'fixture@example.invalid',
    'voter_status' => 'Not registered',
    'employment_status' => 'Student',
    'occupation' => '',
    'household_head' => 'No',
    'emergency_contact' => 'Test contact 09123456789',
    'family_members' => '3',
    'education' => 'College',
    'blood_type' => '',
    'special_needs' => '',
    'password' => 'Test-password-123',
    'confirm_password' => 'Test-password-123',
    'terms' => '1',
];
$valid = validate_registration($input);
approval_check($valid['full_name'] === 'Test Applicant', 'Name construction failed.');
foreach ([['birthdate' => '2025-02-30'], ['birthdate' => '2999-01-01'], ['purok' => 'Unknown'], ['phone' => '123'], ['family_members' => '0'], ['terms' => '0'], ['first_name' => []], ['confirm_password' => 'different']] as $invalid) {
    try {
        validate_registration(array_replace($input, $invalid));
        throw new RuntimeException('Invalid registration accepted.');
    } catch (InvalidArgumentException $expected) {
    }
}
$db = Database::connect();
$db->beginTransaction();
try {
    $adminId = Database::insert('INSERT INTO admin_users (fullname,username,password,role) VALUES (?,?,?,?)', ['Review Test', 'review_' . bin2hex(random_bytes(6)), $valid['password'], 'admin']);
    $admin = ['admin_id' => $adminId, 'role' => 'admin'];
    $id = Database::insert('INSERT INTO residents (full_name,email,phone,address,purok,password,is_active) VALUES (?,?,?,?,?,?,0)', [$valid['full_name'], bin2hex(random_bytes(8)) . '@example.invalid', $input['phone'], 'Barangay Tigbao', $input['purok'], $valid['password']]);
    Database::query('INSERT INTO resident_applications (resident_id,details,valid_id) VALUES (?,?,?)', [$id, json_encode($valid['details']), 'test-fixture.pdf']);
    approval_check(!resident_application_allows_login($id), 'Pending account allowed.');
    try {
        login_resident($id);
        throw new LogicException('Pending login allowed.');
    } catch (RuntimeException $expected) {
    }
    Database::query('UPDATE residents SET is_active = 1 WHERE id = ?', [$id]);
    approval_check(!resident_application_allows_login($id), 'Active flag bypasses approval.');
    try {
        review_resident_application($id, 'approved', '', ['admin_id' => $adminId, 'role' => 'staff']);
        throw new RuntimeException('Staff approved application.');
    } catch (InvalidArgumentException $expected) {
    }
    try {
        review_resident_application($id, 'rejected', '', $admin);
        throw new RuntimeException('Empty rejection reason accepted.');
    } catch (InvalidArgumentException $expected) {
    }
    review_resident_application($id, 'approved', 'Confirmed against barangay records.', $admin);
    approval_check(resident_application_allows_login($id), 'Approved account blocked.');
    login_resident($id);
    approval_check(auth_resident() !== null, 'Approved session rejected.');
    try {
        review_resident_application($id, 'rejected', 'Second review', $admin);
        throw new RuntimeException('Duplicate review accepted.');
    } catch (InvalidArgumentException $expected) {
    }
    Database::query("UPDATE resident_applications SET status = 'pending' WHERE resident_id = ?", [$id]);
    review_resident_application($id, 'rejected', 'Unable to verify residency.', $admin);
    approval_check(!resident_application_allows_login($id), 'Rejected account allowed.');
    approval_check(auth_resident() === null, 'Rejected session still valid.');
    Database::query('DELETE FROM resident_applications WHERE resident_id = ?', [$id]);
    approval_check(resident_application_allows_login($id), 'Legacy account blocked.');
    echo "PASS: validation, pending access, active-flag bypass, reviewer roles, approval, rejection, duplicate review, session invalidation, and legacy compatibility.\n";
} finally {
    $db->rollBack();
    $_SESSION = [];
}
