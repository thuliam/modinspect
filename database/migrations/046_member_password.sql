-- Marketplace: email/password sign-up for members, alongside OAuth (LS-14 Module 7 added Google/Microsoft/Facebook only).
-- Additive and nullable: existing OAuth-only members keep a NULL password_hash and are unaffected. A password account is a members
-- row whose password_hash is set; it has no member_identities row. The bcrypt hash (password_hash(), PASSWORD_DEFAULT) is the only
-- secret stored, never the password itself. Email is matched case-insensitively in PHP (stored lower-cased for password accounts).
ALTER TABLE members ADD COLUMN password_hash VARCHAR(255) NULL AFTER email;
