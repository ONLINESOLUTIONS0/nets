/// Shared client-side input normalizers & validators matching Laravel InputValidator.
class FormValidators {
  static String normalizePhone(String raw) {
    var digits = raw.replaceAll(RegExp(r'[^0-9]'), '');
    if (digits.isEmpty) return '';
    if (digits.length == 12 && digits.startsWith('91')) {
      digits = digits.substring(2);
    } else if (digits.length == 11 && digits.startsWith('0')) {
      digits = digits.substring(1);
    } else if (digits.length > 10 &&
        RegExp(r'^[6-9]\d{9}$').hasMatch(digits.substring(digits.length - 10))) {
      digits = digits.substring(digits.length - 10);
    }
    return digits;
  }

  static String? phone(
    String? raw, {
    bool required = true,
    String label = 'Mobile number',
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? '$label is required' : null;
    }
    final clean = normalizePhone(trimmed);
    if (!RegExp(r'^[6-9]\d{9}$').hasMatch(clean)) {
      return 'Enter valid 10-digit Indian mobile (6-9xxxxxxxxx)';
    }
    return null;
  }

  static String? email(
    String? raw, {
    bool required = false,
    String label = 'Email',
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? '$label is required' : null;
    }
    final ok = RegExp(
      r'^[A-Za-z0-9._%+\-]+@[A-Za-z0-9.\-]+\.[A-Za-z]{2,}$',
    ).hasMatch(trimmed);
    return ok ? null : 'Enter valid email address (e.g. name@example.com)';
  }

  static String? aadhaar(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? 'Aadhaar number is required' : null;
    }
    final digits = trimmed.replaceAll(RegExp(r'[\s\-]'), '');
    if (!RegExp(r'^\d{12}$').hasMatch(digits)) {
      return 'Aadhaar must be exactly 12 digits';
    }
    if (RegExp(r'^(\d)\1{11}$').hasMatch(digits)) {
      return 'Enter a valid 12-digit Aadhaar number';
    }
    return null;
  }

  static String? pan(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim().toUpperCase().replaceAll(' ', '');
    if (trimmed.isEmpty) {
      return required ? 'PAN number is required' : null;
    }
    if (!RegExp(r'^[A-Z]{5}[0-9]{4}[A-Z]$').hasMatch(trimmed)) {
      return 'PAN format must be AAAAA9999A (e.g. ABCDE1234F)';
    }
    return null;
  }

  static String? voterId(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim().toUpperCase().replaceAll(' ', '');
    if (trimmed.isEmpty) {
      return required ? 'Voter ID is required' : null;
    }
    if (!RegExp(r'^[A-Z]{3}[0-9]{7}$').hasMatch(trimmed)) {
      return 'Voter ID must be 3 letters + 7 digits (e.g. ABC1234567)';
    }
    return null;
  }

  static String? passport(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim().toUpperCase().replaceAll(' ', '');
    if (trimmed.isEmpty) {
      return required ? 'Passport number is required' : null;
    }
    if (!RegExp(r'^[A-Z][0-9]{7}$').hasMatch(trimmed)) {
      return 'Passport must be 1 letter + 7 digits (e.g. A1234567)';
    }
    return null;
  }

  static String? drivingLicence(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '')
        .trim()
        .toUpperCase()
        .replaceAll(RegExp(r'[\s\-/]'), '');
    if (trimmed.isEmpty) {
      return required ? 'Driving Licence number is required' : null;
    }
    if (!RegExp(r'^[A-Z]{2}[0-9]{2}[0-9A-Z]{9,13}$').hasMatch(trimmed)) {
      return 'Enter valid Driving Licence (e.g. JK0120200012345)';
    }
    return null;
  }

  static String? identityNumber(
    String? raw,
    String? proofType, {
    bool required = true,
    String label = 'ID number',
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? '$label is required' : null;
    }
    final type = (proofType ?? 'Aadhaar').trim().toLowerCase();
    if (type.contains('aadhaar') || type.contains('aadhar') || type.contains('uid')) {
      return aadhaar(trimmed, required: required);
    }
    if (type.contains('pan')) {
      return pan(trimmed, required: required);
    }
    if (type.contains('voter') || type.contains('epic')) {
      return voterId(trimmed, required: required);
    }
    if (type.contains('passport')) {
      return passport(trimmed, required: required);
    }
    if (type.contains('driv')) {
      return drivingLicence(trimmed, required: required);
    }
    final compact = trimmed.replaceAll(RegExp(r'[\s\-/]'), '');
    if (compact.length < 4 || !RegExp(r'^[A-Za-z0-9]+$').hasMatch(compact)) {
      return 'Enter a valid document number (min 4 characters)';
    }
    return null;
  }

  static String? pinCode(
    String? raw, {
    bool required = false,
    String label = 'PIN code',
  }) {
    final trimmed = (raw ?? '').trim().replaceAll(' ', '');
    if (trimmed.isEmpty) {
      return required ? '$label is required' : null;
    }
    if (!RegExp(r'^[1-9]\d{5}$').hasMatch(trimmed)) {
      return 'Enter a valid 6-digit Indian PIN code';
    }
    return null;
  }

  static String? gst(String? raw) {
    final trimmed = (raw ?? '').trim().toUpperCase();
    if (trimmed.isEmpty) return null;
    if (!RegExp(r'^[0-9]{2}[A-Z]{5}[0-9]{4}[A-Z][1-9A-Z]Z[0-9A-Z]$')
        .hasMatch(trimmed)) {
      return 'Enter valid 15-character GSTIN (e.g. 01AAAAA0000A1Z5)';
    }
    return null;
  }

  static String? ontSerial(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? 'ONT Serial / MAC is required' : null;
    }
    final compact = trimmed.replaceAll(RegExp(r'[^A-Za-z0-9]'), '');
    if (compact.length < 6) {
      return 'ONT Serial / MAC must be at least 6 alphanumeric characters';
    }
    return null;
  }

  static String? password(
    String? raw, {
    bool required = true,
    int minLength = 6,
  }) {
    final val = raw ?? '';
    if (val.isEmpty) {
      return required ? 'Password is required' : null;
    }
    if (val.length < minLength) {
      return 'Password must be at least $minLength characters';
    }
    return null;
  }

  static String? fullName(
    String? raw, {
    bool required = true,
  }) {
    final trimmed = (raw ?? '').trim();
    if (trimmed.isEmpty) {
      return required ? 'Full name is required' : null;
    }
    if (trimmed.length < 2) {
      return 'Enter full name (at least 2 characters)';
    }
    return null;
  }
}
