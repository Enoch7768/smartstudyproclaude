# SmartStudyPro media encryption

## What the application encrypts

New files stored through `MediaService` are encrypted before being written to the persistent media path. The container uses PHP Sodium XChaCha20-Poly1305-IETF authenticated encryption, with independent 1 MiB blocks. Each block has a unique nonce and authenticated associated data binding it to its file header, block index and plaintext length. The response layer decrypts only the blocks needed for the requested HTTP byte range and verifies each block before emitting its plaintext. This preserves bounded video seeking and PDF range loading without writing a complete decrypted copy to disk.

Resumable-upload chunk files are also encrypted individually while an upload is in progress; the assembled plaintext is removed after finalisation or a failed finalisation attempt. The media storage directory and backup sets contain ciphertext. Public images remain public at the application layer by design, but their stored bytes are encrypted at rest. Private course, product and support media still depend on their existing controller-level authentication, ownership and entitlement checks; encryption is not a replacement for authorisation.

## Provision the key before deploying encrypted writes

1. Use PHP Sodium on a trusted machine to generate a 32-byte key:

   ```powershell
   php -r "echo base64_encode(random_bytes(32)), PHP_EOL;"
   ```

2. Store the output in your host's secret manager or a private environment file readable only by the application service account. Do not paste it into GitHub, support tickets, chat, source code, a database, or the media directory.
3. Configure these environment values (replace the example ID and placeholder with the generated key):

   ```dotenv
   MEDIA_ENCRYPTION_ACTIVE_KEY_ID=media-v1
   MEDIA_ENCRYPTION_KEYS={"media-v1":"REPLACE_WITH_BASE64_32_BYTE_KEY"}
   ```

4. Preserve a separately controlled, encrypted escrow copy of the key. A media backup without the matching key is intentionally not decryptable. Do not put the key into the backup directory.
5. Confirm PHP Sodium is available and that the application can read the environment settings. The application fails closed for new media writes when a valid active key is not configured.

For key rollover, add the new key ID to the JSON map while retaining all old key IDs needed by existing media, then set the new ID as active. The current migration command migrates plaintext legacy media; it does not re-encrypt already encrypted media. Do not delete an old key until a dedicated re-encryption operation has converted every object that uses it and restore tests have passed.

## Migrate existing plaintext uploads

Do this during a maintenance window, with uploads and media replacement operations paused.

1. Provision and securely escrow the media key.
2. Take a complete backup using the existing backup command and verify it:
   ```powershell
   php tools/backup.php
   php tools/backup.php --verify="ABSOLUTE_PATH_TO_BACKUP_SET"
   ```
3. Run the migration in dry-run mode:
   ```powershell
   php tools/encrypt-media.php
   ```
4. Review the number of legacy and already encrypted files. Then encrypt and verify each legacy file:
   ```powershell
   php tools/encrypt-media.php --confirm
   ```
5. The migration is resumable: already encrypted files are skipped. It writes a temporary encrypted file, decrypts and hashes it for verification, then atomically replaces the original. If replacement fails, it attempts to restore the original path.
6. Run the dry-run again. It should report zero legacy media. Open representative public images, course videos, PDFs, product-library files and support attachments and verify range seeking and access control.
7. Create and verify a new backup, restore it to an isolated target, and verify that the restored encrypted media can be decrypted with the separately held key.

Do not delete the pre-migration backup until the restored application and all media have been checked.

## Backup and recovery

Backup/restore copies ciphertext and verifies ciphertext checksums. The key is deliberately excluded. Recovery requires both:
- the complete backup set; and
- the exact media encryption key ID and key material used by the backed-up objects.

Store the key escrow separately from the backup, with access limited to designated operators. Test recovery periodically. Losing the only copy of a key makes the corresponding media permanently unrecoverable.

## Operational boundaries

- Use HTTPS end-to-end. At-rest encryption does not protect a media stream sent over plaintext HTTP.
- Keep `STORAGE_PATH` outside the public document root and retain the web-server deny rules.
- Do not expose raw storage paths or create static aliases to the uploads directory.
- Keep access checks in the course, product and support controllers. A valid encryption key must never be treated as proof that a user is entitled to a file.
- Encryption does not stop a legitimately authorised viewer from screen recording, photographing a display or capturing content after it has been decrypted by their browser.
- Host-level KMS/HSM integration, key access auditing, malware scanning and secure off-site backup remain infrastructure responsibilities. The environment-key mode is a deployment-managed key model, not a claim of certified KMS/HSM compliance.
