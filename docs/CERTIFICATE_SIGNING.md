# SmartStudyPro certificate signing

New certificates are sealed with Ed25519 signatures using PHP Sodium. The signed payload binds the issuer, issuer URL, certificate number, recipient name, course title and exact UTC issue timestamp. The private key signs; the public-key registry verifies. The private key is never stored in the database or repository.

## Generate the production keypair

Run this once on a trusted machine with PHP Sodium:

```powershell
php tools/generate-certificate-keys.php
```

Copy the three emitted variables into the production environment or secret manager:

- `CERTIFICATE_SIGNING_KEY_ID`
- `CERTIFICATE_SIGNING_SECRET_KEY`
- `CERTIFICATE_SIGNING_PUBLIC_KEYS`

Never commit the secret key, put it in a public file, or paste it into support tickets. Back it up in an encrypted offline secret store. If it is lost, existing credentials remain verifiable as long as their public key remains trusted, but new certificates cannot be signed with that key.

## Key rotation

Generate a new keypair and set its key ID and secret as the active signing key. Add the new public key to `CERTIFICATE_SIGNING_PUBLIC_KEYS` while retaining every previous key ID/public-key entry. Old certificates continue to verify against their original key ID.

## Verification and legacy records

The public verification endpoint checks the detached Ed25519 signature and compares the signed payload with the live certificate fields. A changed recipient, course, number or issue timestamp fails verification. Revocation is checked separately.

Certificates issued before this signing feature have no historical signature. They remain discoverable in the registry but are explicitly marked as legacy/unsealed; they are not retroactively described as cryptographically signed. New certificate issuance fails closed if the active signing key is missing or inconsistent.

The certificate HTML includes a hidden machine-readable proof block. A printed copy or screenshot can still be visually copied; use the official verification URL to confirm the record and signature. A signature detects altered credential data, it does not prevent someone from reproducing the artwork.
