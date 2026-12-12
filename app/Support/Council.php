<?php
declare(strict_types=1);

function council_members(): array
{
    $defaults = [
        'captain' => ['Celestina C. Rubio', 'Barangay Captain', ''],
        'secretary' => ['Lenie S. Saldivar', 'Secretary', ''],
        'treasurer' => ['Leonila S. Escabillas', 'Treasurer', ''],
        'kagawad_1' => ['Gil L. Montañez', 'Barangay Kagawad', 'Committee on Appropriation'],
        'kagawad_2' => ['Victor A. Acdal', 'Barangay Kagawad', 'Committee on Peace & Order / BADAC'],
        'kagawad_3' => ['Levi S. Ranque', 'Barangay Kagawad', 'Committee on Agriculture'],
        'kagawad_4' => ['Lorna C. Basagan', 'Barangay Kagawad', 'Committee on Education & Social Services'],
        'kagawad_5' => ['Gregorio L. Selpa', 'Barangay Kagawad', 'Committee on BDRRMC'],
        'kagawad_6' => ['Emelito T. Ranque', 'Barangay Kagawad', 'Committee on Infrastructure, Waterworks & Environment'],
        'kagawad_7' => ['Mark Anthony Yamson', 'Barangay Kagawad', 'Committee on Women & Family / Solid Waste Management'],
        'sk_chair' => ['Louegie Y. Respecia', 'SK Chairman', 'Committee on Youth, Sports & Activities'],
    ];
    $members = [];
    foreach ($defaults as $slot => [$name, $role, $committee]) {
        $member = compact('name', 'role', 'committee') + ['photo' => '', 'term_start' => '', 'term_end' => ''];
        $saved = json_decode(get_setting('council_' . $slot, '{}'), true);
        foreach ($member as $field => $value) {
            if (is_array($saved) && isset($saved[$field]) && is_string($saved[$field])) {
                $member[$field] = $saved[$field];
            }
        }
        $members[$slot] = $member;
    }
    return $members;
}

function council_term_status(array $member): string
{
    $today = date('Y-m-d');
    if ($member['term_start'] !== '' && $member['term_start'] > $today) return 'Upcoming term';
    if ($member['term_end'] !== '' && $member['term_end'] < $today) return 'Term ended';
    return '';
}

function validate_council_member(array $input): array
{
    $member = [];
    foreach (['name' => 120, 'role' => 100, 'committee' => 200, 'term_start' => 10, 'term_end' => 10] as $field => $limit) {
        if (!is_string($input[$field] ?? '')) throw new InvalidArgumentException('Invalid official details.');
        $member[$field] = trim($input[$field] ?? '');
        if (mb_strlen($member[$field]) > $limit) throw new InvalidArgumentException('Please shorten the ' . str_replace('_', ' ', $field) . '.');
    }
    if ($member['name'] === '' || $member['role'] === '') throw new InvalidArgumentException('Name and position are required.');
    foreach (['term_start', 'term_end'] as $field) {
        $date = $member[$field];
        $parsed = DateTimeImmutable::createFromFormat('!Y-m-d', $date);
        if ($date !== '' && (!$parsed || $parsed->format('Y-m-d') !== $date)) throw new InvalidArgumentException('Enter valid term dates.');
    }
    if ($member['term_start'] !== '' && $member['term_end'] !== '' && $member['term_start'] > $member['term_end']) {
        throw new InvalidArgumentException('Term end must be on or after term start.');
    }
    return $member;
}
