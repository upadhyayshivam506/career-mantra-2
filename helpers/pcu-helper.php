<?php

declare(strict_types=1);

function is_pcu_college_id(string $collegeId): bool
{
    return strtoupper(trim($collegeId)) === 'PCU';
}

function pcu_debug_log_path(): string
{
    return dirname(__DIR__) . DIRECTORY_SEPARATOR . 'pcu_debug.txt';
}

function pcu_extract_lead_value(array $lead, array $keys): string
{
    foreach ($keys as $key) {
        if (!array_key_exists($key, $lead)) {
            continue;
        }

        return trim((string) $lead[$key]);
    }

    return '';
}

function pcu_clean_mobile(string $mobile): string
{
    $digits = preg_replace('/\D+/', '', $mobile);

    return is_string($digits) ? $digits : '';
}

function pcu_normalize_course_value(string $course): string
{
    $normalized = strtoupper(trim($course));
    $normalized = preg_replace('/[^A-Z0-9]+/', '', $normalized);

    return is_string($normalized) ? $normalized : '';
}

function pcu_map_course_value(string $course): array
{
    $normalizedCourse = pcu_normalize_course_value($course);
    $isPostGraduate = str_contains($normalizedCourse, 'MBA') || str_contains($normalizedCourse, 'PGDM');

    return [
        'normalized_course' => $normalizedCourse,
        'course_output' => $isPostGraduate ? 'MBA General' : 'BBA',
        'vertical' => $isPostGraduate ? 'PG' : 'UG',
    ];
}

function pcu_normalize_specialization_value(string $specialization): string
{
    $normalized = strtolower(trim($specialization));
    $normalized = preg_replace('/[^a-z0-9]+/', ' ', $normalized);
    $normalized = is_string($normalized) ? trim(preg_replace('/\s+/', ' ', $normalized) ?? '') : '';

    return $normalized;
}

function pcu_map_specialization_value(string $specialization): array
{
    $normalizedSpecialization = pcu_normalize_specialization_value($specialization);
    $compactSpecialization = preg_replace('/[^a-z0-9]+/', '', strtolower($specialization));
    $compactSpecialization = is_string($compactSpecialization) ? $compactSpecialization : '';
    $spacedSpecialization = ' ' . $normalizedSpecialization . ' ';

    $specializationOutput = 'Marketing';

    if (str_contains($compactSpecialization, 'finance')) {
        $specializationOutput = 'Finance';
    } elseif (str_contains($compactSpecialization, 'marketing')) {
        $specializationOutput = 'Marketing';
    } elseif (
        str_contains($compactSpecialization, 'human')
        || str_contains($spacedSpecialization, ' hr ')
        || str_starts_with($compactSpecialization, 'hr')
    ) {
        $specializationOutput = 'Human Resource';
    }

    return [
        'normalized_specialization' => $normalizedSpecialization,
        'specialization_output' => $specializationOutput,
    ];
}

function pcu_append_debug_log(array $entry): void
{
    $entry['logged_at'] = date('c');
    $jsonEntry = json_encode($entry, JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE);

    if (!is_string($jsonEntry)) {
        $jsonEntry = '{"error":"Unable to encode PCU debug entry"}';
    }

    file_put_contents(pcu_debug_log_path(), $jsonEntry . PHP_EOL, FILE_APPEND | LOCK_EX);
}

function pcu_build_lead_payload(array $lead): array
{
    $name = pcu_extract_lead_value($lead, ['name', 'Name']);
    $email = pcu_extract_lead_value($lead, ['email', 'Email']);
    $mobile = pcu_clean_mobile(pcu_extract_lead_value($lead, ['mobile', 'Mobile', 'phone', 'Phone']));
    $state = pcu_extract_lead_value($lead, ['state', 'State']);
    $city = pcu_extract_lead_value($lead, ['city', 'City']);
    $courseInput = pcu_extract_lead_value($lead, ['course', 'Course']);
    $specializationInput = pcu_extract_lead_value($lead, ['specialization', 'Specialization']);

    $courseDetails = pcu_map_course_value($courseInput);
    $specializationDetails = pcu_map_specialization_value($specializationInput);

    pcu_append_debug_log([
        'event' => 'payload_prepared',
        'course_input' => $courseInput,
        'normalized_course' => $courseDetails['normalized_course'],
        'specialization_input' => $specializationInput,
        'normalized_specialization' => $specializationDetails['normalized_specialization'],
        'course_output' => $courseDetails['course_output'],
        'specialization_output' => $specializationDetails['specialization_output'],
        'vertical' => $courseDetails['vertical'],
    ]);

    return [
        'college_id' => '5674',
        'source' => 'career_mantra',
        'name' => $name,
        'email' => $email,
        'mobile' => $mobile,
        'country_code' => '91',
        'state' => $state,
        'city' => $city,
        'course' => $courseDetails['course_output'],
        'specialization' => $specializationDetails['specialization_output'],
        'vertical' => $courseDetails['vertical'],
        'secret_key' => '0ac841e88c5faf0f145087487174cc29',
    ];
}

function pcu_append_response_debug_log(array $payload, int $httpCode, string $response, bool $success): void
{
    pcu_append_debug_log([
        'event' => 'api_response',
        'college_id' => (string) ($payload['college_id'] ?? '5674'),
        'email' => (string) ($payload['email'] ?? ''),
        'mobile' => (string) ($payload['mobile'] ?? ''),
        'course_output' => (string) ($payload['course'] ?? ''),
        'specialization_output' => (string) ($payload['specialization'] ?? ''),
        'vertical' => (string) ($payload['vertical'] ?? ''),
        'http_code' => $httpCode,
        'success' => $success,
        'response' => $response,
    ]);
}
