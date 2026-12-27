<?php

namespace App\Support;

/**
 * Shared input normalization & strict Indian telecom/KYC/HRMS validation helpers.
 */
class InputValidator
{
    /**
     * Normalize an Indian mobile number by stripping separators and leading +91 / 0 when 10+ digits.
     */
    public static function normalizePhone(?string $raw): string
    {
        $digits = preg_replace('/[^0-9]/', '', (string) ($raw ?? ''));
        if ($digits === null || $digits === '') {
            return '';
        }
        if (strlen($digits) === 12 && str_starts_with($digits, '91')) {
            $digits = substr($digits, 2);
        } elseif (strlen($digits) === 11 && str_starts_with($digits, '0')) {
            $digits = substr($digits, 1);
        } elseif (strlen($digits) > 10 && preg_match('/^[6-9]\d{9}$/', substr($digits, -10))) {
            $digits = substr($digits, -10);
        }
        return $digits;
    }

    public static function validateMobile(?string $raw, bool $required = true, string $label = 'Mobile number'): ?string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return $required ? "{$label} is required." : null;
        }
        $phone = self::normalizePhone($trimmed);
        if (!preg_match('/^[6-9]\d{9}$/', $phone)) {
            return "{$label} must be a valid 10-digit Indian mobile number starting with 6-9.";
        }
        return null;
    }

    public static function validateEmail(?string $raw, bool $required = false, string $label = 'Email address'): ?string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return $required ? "{$label} is required." : null;
        }
        if (!filter_var($trimmed, FILTER_VALIDATE_EMAIL)) {
            return "{$label} must be a valid email address (e.g. name@example.com).";
        }
        return null;
    }

    public static function normalizeIdentity(?string $raw, ?string $proofType): string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return '';
        }
        $type = strtolower(trim((string) ($proofType ?? 'aadhaar')));
        if (str_contains($type, 'aadhaar') || str_contains($type, 'aadhar') || str_contains($type, 'uid')) {
            return preg_replace('/[^0-9]/', '', $trimmed) ?? $trimmed;
        }
        if (
            str_contains($type, 'pan') ||
            str_contains($type, 'voter') ||
            str_contains($type, 'epic') ||
            str_contains($type, 'passport') ||
            str_contains($type, 'driv')
        ) {
            return strtoupper(preg_replace('/\s+/', '', $trimmed) ?? $trimmed);
        }
        return $trimmed;
    }

    public static function validateIdentityNumber(?string $raw, ?string $proofType = 'Aadhaar', bool $required = true, string $label = 'ID proof number'): ?string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return $required ? "{$label} is required." : null;
        }
        $type = strtolower(trim((string) ($proofType ?? 'aadhaar')));
        if ($type === '') {
            $type = 'aadhaar';
        }
        $clean = self::normalizeIdentity($trimmed, $type);

        if (str_contains($type, 'aadhaar') || str_contains($type, 'aadhar') || str_contains($type, 'uid')) {
            if (!preg_match('/^(?!(\d)\1{11})\d{12}$/', $clean)) {
                return 'Aadhaar number must be exactly 12 valid digits (e.g. 1234 5678 9012).';
            }
            return null;
        }

        if (str_contains($type, 'pan')) {
            if (!preg_match('/^[A-Z]{5}[0-9]{4}[A-Z]$/', $clean)) {
                return 'PAN number must follow format AAAAA9999A (e.g. ABCDE1234F).';
            }
            return null;
        }

        if (str_contains($type, 'voter') || str_contains($type, 'epic')) {
            if (!preg_match('/^[A-Z]{3}[0-9]{7}$/', $clean)) {
                return 'Voter ID (EPIC) must be 3 letters followed by 7 digits (e.g. ABC1234567).';
            }
            return null;
        }

        if (str_contains($type, 'passport')) {
            if (!preg_match('/^[A-Z][0-9]{7}$/', $clean)) {
                return 'Passport number must be 1 letter followed by 7 digits (e.g. A1234567).';
            }
            return null;
        }

        if (str_contains($type, 'driv')) {
            if (!preg_match('/^[A-Z]{2}[0-9]{2}[0-9A-Z]{9,13}$/', str_replace(['-', '/'], '', $clean))) {
                return 'Driving Licence must start with 2-letter state code and 2 RTO digits (e.g. JK0120200012345).';
            }
            return null;
        }

        // Electricity Bill, Rent Agreement, etc.
        if (strlen($trimmed) < 4 || !preg_match('/[A-Za-z0-9]{4,}/', str_replace([' ', '-', '/'], '', $trimmed))) {
            return "{$label} must be at least 4 valid alphanumeric characters.";
        }
        return null;
    }

    public static function validatePinCode(?string $raw, bool $required = false, string $label = 'PIN code'): ?string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return $required ? "{$label} is required." : null;
        }
        $clean = preg_replace('/\s+/', '', $trimmed) ?? $trimmed;
        if (!preg_match('/^[1-9]\d{5}$/', $clean)) {
            return "{$label} must be a valid 6-digit Indian PIN code.";
        }
        return null;
    }

    public static function validateGst(?string $raw): ?string
    {
        $trimmed = strtoupper(trim((string) ($raw ?? '')));
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$/', $trimmed)) {
            return 'GSTIN must be a valid 15-character GST number (e.g. 01AAAAA0000A1Z5).';
        }
        return null;
    }

    public static function validateIfsc(?string $raw): ?string
    {
        $trimmed = strtoupper(trim((string) ($raw ?? '')));
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^[A-Z]{4}0[A-Z0-9]{6}$/', $trimmed)) {
            return 'IFSC code must be 11 characters with 0 as the 5th character (e.g. JAKA0PULWAM).';
        }
        return null;
    }

    public static function validateUpi(?string $raw): ?string
    {
        $trimmed = trim((string) ($raw ?? ''));
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^[a-zA-Z0-9._\-]{2,256}@[a-zA-Z0-9]{2,64}$/', $trimmed)) {
            return 'UPI ID must follow handle@bank format (e.g. name@okaxis).';
        }
        return null;
    }

    public static function validateBankAccount(?string $raw): ?string
    {
        $trimmed = preg_replace('/\s+/', '', (string) ($raw ?? '')) ?? '';
        if ($trimmed === '') {
            return null;
        }
        if (!preg_match('/^\d{9,18}$/', $trimmed)) {
            return 'Bank account number must be 9 to 18 digits.';
        }
        return null;
    }

    public static function validateKycFields(array $data, bool $phoneRequired = true, bool $idRequired = true): ?string
    {
        $checks = [
            self::validateMobile($data['phone'] ?? null, $phoneRequired, 'Customer mobile number'),
            self::validateMobile($data['alternate_mobile'] ?? null, false, 'Alternate mobile number'),
            self::validateEmail($data['email'] ?? null, false, 'Customer email'),
            self::validateIdentityNumber(
                $data['national_id'] ?? null,
                $data['identity_proof_type'] ?? 'Aadhaar',
                $idRequired,
                'Identity proof number'
            ),
            self::validateIdentityNumber(
                $data['address_proof_number'] ?? null,
                $data['address_proof_type'] ?? 'Electricity Bill',
                false,
                'Address proof number'
            ),
            self::validatePinCode($data['pin_code'] ?? null, false, 'Installation PIN code'),
            self::validatePinCode($data['perm_pin_code'] ?? null, false, 'Permanent address PIN code'),
            self::validateGst($data['gst_number'] ?? null),
        ];

        foreach ($checks as $err) {
            if ($err !== null) {
                return $err;
            }
        }
        return null;
    }
}
