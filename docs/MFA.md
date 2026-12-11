# Multi-factor authentication

SmartStudyPro supports optional multi-factor authentication for **all account roles**, including students and administrators. MFA is configured from **Account security** in the signed-in account navigation.

## Supported methods

### Authenticator apps (TOTP)

Users can enroll a time-based authenticator app compatible with RFC 6238. The implementation uses SHA-1, six-digit codes and a 30-second period, with a one-step clock tolerance. Examples of compatible apps include Google Authenticator, Microsoft Authenticator and 1Password.

The setup screen generates a QR code locally in PHP and provides a manual setup key as a fallback. The provisioning URI carries the SmartStudyPro issuer, the user's account display name, SHA-1, six digits and a 30-second period. The QR payload is never sent to an external image or QR service. Users must confirm a current code before the factor is enabled.

### Passkeys and physical security keys (WebAuthn)

Users can register platform authenticators (device biometrics such as fingerprint/face unlock or device PIN) and external FIDO2 security keys. SmartStudyPro does not receive or store biometric data; the authenticator performs local user verification and returns a signed WebAuthn assertion.

The implementation:
- Uses the configured `APP_URL` origin and host as the WebAuthn origin and relying-party ID.
- Requires user presence and user verification.
- Requests privacy-preserving `attestation: none`.
- Supports ES256 (P-256 / ECDSA) and RS256 (RSA PKCS#1 v1.5 with SHA-256) credentials.
- Binds each credential to its owning account.
- Validates the one-time challenge, client-data type, origin, RP ID hash, authenticator flags and assertion signature.
- Enforces a five-minute challenge lifetime and rejects challenge replay.
- Tracks authenticator signature counters where devices provide them.

WebAuthn requires HTTPS in production. HTTP is accepted only for localhost development. The exact configured `APP_URL` host is the relying-party ID; users must sign in using that canonical host. Do not alternate between different hostnames when registering and using passkeys.

## Sign-in and recovery

When an account has at least one confirmed MFA factor, password sign-in and Google sign-in stop at a second-factor challenge. Users can complete it with a TOTP code, a registered passkey/security key, or an unused recovery code.

Enrollment creates ten random one-time recovery codes. They are stored as password hashes and shown only once. Users should save them in a private password manager or other secure offline location. A recovery code is consumed atomically and cannot be reused. TOTP and recovery-code verification is rate-limited per account (ten attempts per ten-minute window) in addition to endpoint/IP throttles.

Adding a second factor requires the current password and, where an existing factor is present, proof from the existing factor or an unused recovery code. This allows users to add a new method even if their passkey-capable browser is temporarily unavailable. Removing a passkey requires current-password verification and a second-factor step-up when no TOTP factor is active. Disabling TOTP requires the current password and a valid TOTP/recovery code. Enrolling or disabling factors revokes other sessions so those devices must authenticate again.

MFA is optional per account; users are not automatically enrolled or locked out by default. Administrators and students can both enable it.

## Secret storage and backup

TOTP secrets are encrypted using libsodium secretbox. The application creates a random 256-bit encryption key at:

`STORAGE_PATH/mfa.key`

The file is created with owner-only permissions (`0600`) inside private storage. It is not stored in the database, public assets or source control.

**Back up `mfa.key` securely.** It is required to decrypt existing TOTP secrets. Store it in the same separately encrypted secrets backup as `.env`, certificate-signing keys and provider credentials, but keep access restricted. Routine application backup sets do not replace this secrets backup.

If `mfa.key` is missing while encrypted TOTP records exist, the application fails closed and asks the operator to restore the original key. Do not delete or regenerate the key on a live installation: existing TOTP secrets would become unrecoverable. If the key is lost, users with passkeys or recovery options may still be able to sign in; otherwise an account recovery process is required.

## Deployment checklist

- [ ] Set the canonical `APP_URL` to the HTTPS hostname users will actually use.
- [ ] Ensure `STORAGE_PATH` is outside the public web root and writable only by the application account.
- [ ] Verify `mfa.key` is created with mode `0600` after the first TOTP enrollment.
- [ ] Include `mfa.key` in a separately encrypted secrets backup and test recovery.
- [ ] Test TOTP enrollment, login, code replay rejection, recovery-code use and factor removal.
- [ ] Test passkey enrollment/login with a platform authenticator (biometric or device PIN).
- [ ] Test a physical FIDO2 security key in the supported browsers and hosting environment.
- [ ] Test Google sign-in for an account with MFA enabled.
- [ ] Confirm other sessions are revoked after MFA enrollment.
- [ ] Ensure users save recovery codes before leaving the one-time display.

## Implementation and verification notes

The automated suite exercises TOTP provisioning/verification, encrypted key storage and permissions, one-time recovery codes, TOTP replay prevention, password and Google MFA challenge flow, account-role access, session revocation, WebAuthn registration parsing, origin checks, account binding, P-256 signature verification, RSA signature verification and challenge replay rejection.

Automated cryptographic tests do not replace manual testing with real browser/device authenticators. Complete browser testing on the production HTTPS hostname before declaring passkey support fully operational.
