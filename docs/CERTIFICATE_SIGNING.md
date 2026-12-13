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

Back up `.env` and the current public-key registry to an encrypted offline location before rotating. Then run the dedicated CLI tool:

```bash
php tools/rotate-certificate-keys.php --confirm
```

The tool requires an existing migrated database, validates the active Ed25519 keypair, checks that every key ID referenced by an issued certificate remains in the registry, generates a new keypair, and adds its public key without removing historical entries. It updates the active key ID and secret in `.env` atomically and never prints the private key. After rotation, verify sample certificates from every retained key ID and keep the encrypted pre-rotation backup. Do not use the initial-install command for rotation.

## Verification and legacy records

The public verification endpoint checks the detached Ed25519 signature and compares the signed payload with the live certificate fields. A changed recipient, course, number or issue timestamp fails verification. Revocation is checked separately.

Certificates issued before this signing feature have no historical signature. They remain discoverable in the registry but are explicitly marked as legacy/unsealed; they are not retroactively described as cryptographically signed. New certificate issuance fails closed if the active signing key is missing or inconsistent.

The certificate HTML includes a hidden machine-readable proof block. A printed copy or screenshot can still be visually copied; use the official verification URL to confirm the record and signature. A signature detects altered credential data, it does not prevent someone from reproducing the artwork.
