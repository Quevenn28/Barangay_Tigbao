<?php
declare(strict_types=1);

function registration_fields(): array
{
    return [
        'first_name' => ['First Name', 'text', true],
        'middle_name' => ['Middle Name', 'text', false],
        'last_name' => ['Last Name', 'text', true],
        'birthdate' => ['Birthdate', 'date', true],
        'place_of_birth' => ['Place of Birth', 'text', true],
        'gender' => ['Gender', ['Male', 'Female', 'Prefer not to say'], true],
        'civil_status' => ['Civil Status', ['Single', 'Married', 'Widowed', 'Separated', 'Annulled'], true],
        'religion' => ['Religion (optional)', 'text', false],
        'purok' => ['Purok', array_map(static fn($i) => 'Purok ' . $i, range(1, 10)), true],
        'phone' => ['Mobile Number (09xxxxxxxxx)', 'tel', true],
        'email' => ['Email Address', 'email', true],
        'voter_status' => ['Voter Status', ['Registered voter', 'Not registered', 'Prefer not to say'], true],
        'employment_status' => ['Employment Status', ['Employed', 'Self-employed', 'Unemployed', 'Student', 'Retired', 'Other'], true],
        'occupation' => ['Occupation (optional)', 'text', false],
        'household_head' => ['Household Head?', ['Yes', 'No'], true],
        'emergency_contact' => ['Emergency Contact Person / Number', 'text', true],
        'family_members' => ['Number of Family Members', 'number', true],
        'education' => ['Educational Attainment', ['No formal education', 'Elementary', 'High school', 'Senior high school', 'Vocational', 'College', 'Postgraduate', 'Prefer not to say'], true],
        'blood_type' => ['Blood Type (optional)', ['', 'Unknown', 'A+', 'A-', 'B+', 'B-', 'AB+', 'AB-', 'O+', 'O-'], false],
        'special_needs' => ['Disability / Special Needs (optional)', 'text', false],
    ];
}

function validate_registration(array $input): array
{
    $details = [];
    foreach (registration_fields() as $key => [$label, $type, $required]) {
        $value = $input[$key] ?? '';
        if (!is_string($value)) throw new InvalidArgumentException('Invalid ' . $label . '.');
        $value = trim($value);
        if ($required && $value === '') throw new InvalidArgumentException($label . ' is required.');
        $limit = $key === 'email' ? 150 : ($key === 'purok' ? 50 : 200);
        if (mb_strlen($value) > $limit) throw new InvalidArgumentException($label . ' is too long.');
        if (is_array($type) && $value !== '' && !in_array($value, $type, true)) throw new InvalidArgumentException('Select a valid ' . $label . '.');
        $details[$key] = $value;
    }
    $birth = DateTimeImmutable::createFromFormat('!Y-m-d', $details['birthdate']);
    $today = new DateTimeImmutable('today');
    if (!$birth || $birth->format('Y-m-d') !== $details['birthdate'] || $birth > $today || $birth < $today->modify('-130 years')) throw new InvalidArgumentException('Enter a valid birthdate.');
    $familyMembers = filter_var($details['family_members'], FILTER_VALIDATE_INT);
    if ($familyMembers === false || $familyMembers < 1 || $familyMembers > 100) throw new InvalidArgumentException('Enter a valid number of family members.');
    if (!filter_var($details['email'], FILTER_VALIDATE_EMAIL)) throw new InvalidArgumentException('Enter a valid email address.');
    if (!preg_match('/^09[0-9]{9}$/', $details['phone'])) throw new InvalidArgumentException('Mobile number must contain 11 digits starting with 09.');
    $fullName = implode(' ', array_filter([$details['first_name'], $details['middle_name'], $details['last_name']], static fn($part) => $part !== ''));
    if (mb_strlen($fullName) > 100) throw new InvalidArgumentException('Full name must be 100 characters or fewer.');
    $password = $input['password'] ?? '';
    if (!is_string($password) || strlen($password) < 8 || strlen($password) > 72) throw new InvalidArgumentException('Password must be between 8 and 72 bytes.');
    if ($password !== ($input['confirm_password'] ?? null)) throw new InvalidArgumentException('Passwords do not match.');
    if (($input['terms'] ?? '') !== '1') throw new InvalidArgumentException('Please agree to the terms and acknowledge the privacy policy.');
    return ['details' => $details, 'full_name' => $fullName, 'password' => password_hash($password, PASSWORD_BCRYPT)];
}

function resident_application_allows_login(int $id): bool
{
    $application = Database::fetchOne('SELECT status FROM resident_applications WHERE resident_id = ?', [$id]);
    return $application === null || $application['status'] === 'approved';
}

function review_resident_application(int $id, string $decision, string $notes, array $admin, ?string $masterCode = null): void
{
    if (staff_role($admin) !== 'captain') throw new InvalidArgumentException('Only the Captain can review applications.');
    assert_role($admin, ['captain']);
    if (!in_array($decision, ['approved', 'rejected'], true)) throw new InvalidArgumentException('Invalid review decision.');
    if (mb_strlen($notes) > 2000 || ($decision === 'rejected' && trim($notes) === '')) throw new InvalidArgumentException('Provide a rejection reason (maximum 2,000 characters).');
    Database::transaction(function () use ($id, $decision, $notes, $admin, $masterCode): void {
        $application = Database::fetchOne('SELECT status,details FROM resident_applications WHERE resident_id = ? FOR UPDATE', [$id]);
        if (!$application || $application['status'] !== 'pending') throw new InvalidArgumentException('This application has already been reviewed or does not exist.');
        Database::query('UPDATE resident_applications SET status = ?, review_notes = ?, reviewed_by = ?, reviewed_at = NOW() WHERE resident_id = ?', [$decision, $notes, $admin['admin_id'], $id]);
        $approved = $decision === 'approved' ? 1 : 0;
        if ($approved) link_approved_master($id, json_decode($application['details'], true, 512, JSON_THROW_ON_ERROR), $admin, $masterCode);
        Database::query('UPDATE residents SET is_active = ?, is_verified = ? WHERE id = ?', [$approved, $approved, $id]);
        log_activity('admin', (int) $admin['admin_id'], 'resident_application_' . $decision, 'Reviewed resident application #' . $id);
        audit_event($admin, 'resident_application_'.$decision, 'resident', $id, ['status'=>'pending'], ['status'=>$decision], $notes);
    });
}
