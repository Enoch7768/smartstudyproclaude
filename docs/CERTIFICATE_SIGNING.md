# SmartStudyPro certificate signing

New certificates are sealed with Ed25519 signatures using PHP Sodium. The signed payload binds the issuer identity, certificate number, recipient name, course title and exact UTC issue timestamp. The private key signs; the public-key registry verifies. The private key is never stored in the database or repository.

## Create the initial keypair

Run this during a fresh installation with PHP Sodium:

```powershell
php tools/configure-certificate-keys.php --initial-install
```

The command verifies a complete existing pair or generates a new Ed25519 pair and writes the three settings directly into the private `.env` file. It does not print the secret key. Keep `.env` outside the public web root and restrict its permissions:

- `CERTIFICATE_SIGNING_KEY_ID`
- `CERTIFICATE_SIGNING_SECRET_KEY`
- `CERTIFICATE_SIGNING_PUBLIC_KEYS`

Never commit the secret key, put it in a public file, or paste it into support tickets. Back it up in an encrypted offline secret store. If it is lost, existing credentials remain verifiable as long as their public key remains trusted, but new certificates cannot be signed with that key.

## Key rotation

Do not use the initial-setup key configuration command as a production rotation procedure. A rotation must generate a new keypair, set its key ID and secret as the active signing key, and merge the new public key into `CERTIFICATE_SIGNING_PUBLIC_KEYS` while retaining every previous key ID/public-key entry. Verify a sample certificate for every retained key ID before deployment. Keep an encrypted offline copy of the previous `.env` and key registry. Old certificates continue to verify against their original key ID.

## Verification and legacy records

The public verification endpoint checks the detached Ed25519 signature and compares the signed payload with the live certificate fields. A changed recipient, course, number or issue timestamp fails verification. Revocation is checked separately.

Certificates issued before this signing feature have no historical signature. They remain discoverable in the registry but are explicitly marked as legacy/unsealed; they are not retroactively described as cryptographically signed. New certificate issuance fails closed if the active signing key is missing or inconsistent.

The certificate HTML includes a hidden machine-readable proof block. A printed copy or screenshot can still be visually copied; use the official verification URL to confirm the record and signature. A signature detects altered credential data, it does not prevent someone from reproducing the artwork.
