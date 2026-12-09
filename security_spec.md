# e-Kantin Firestore Security Specification (Phase 0 TDD)

## 1. Data Invariants
1. Only Google-verified users (`request.auth.token.email_verified == true`) who are either the bootstrapped owner (`supersayya93@gmail.com`) or listed in `/staff/{uid}` with `active == true` can read or write operational kantin collections (`santri`, `products`, `transactions`, `settings`).
2. Self-assigned roles are impossible: creating `/staff/{uid}` requires a valid, active `/staff_invites/{inviteId}` whose `email` matches `request.auth.token.email` and whose `role` equals the requested `role`.
3. Every `transactions` creation references an existing `santri/{santriDocId}`, records `kasirUid == request.auth.uid`, and enforces server timestamps (`request.time`).
4. `transactions/{trxId}/details/{detailId}` can only be created atomically alongside or after its parent `transactions/{trxId}` (`existsAfter` / `exists` Master Gate).
5. Kasir users can only update `saldo` + `updatedAt` on `santri` and `stok` + `updatedAt` on `products` during POS operations; profile/catalog management and transaction voiding require `pengurus` or `admin`.
6. Secret Fonnte tokens live in `/admin_secrets/{secretId}` and are strictly readable/writable by `admin` only.
7. Every document ID matches `^[a-zA-Z0-9_\-]+$` and every string has explicit `.size()` bounds matching `firebase-blueprint.json`.

## 2. Dirty Dozen Attack Payloads (Must All Return PERMISSION_DENIED)
1. **Unauthenticated Read/List**: Anonymous request to `list /santri` or `get /products/prod_1`.
2. **Unverified Email Write**: Authenticated user with `email_verified: false` attempting `create /transactions/trx_1`.
3. **Unauthorized Signed-In User**: Google-verified random Gmail user (not invited) attempting `list /santri`.
4. **Self-Assigned Admin Escalation**: Invited `kasir` creating `/staff/{uid}` with `role: "admin"` instead of invited `role: "kasir"`.
5. **Shadow Field Injection (Create)**: Active staff creating `/products/p_1` with an extra shadow field `discountOverride: 99`.
6. **Shadow Field Injection (Update)**: Active kasir updating `/santri/s_1` with `{ saldo: 500000, statusHutang: "diizinkan", updatedAt: serverTimestamp() }`.
7. **ID Poisoning**: Creating `/santri/bad..id$with#spaces` or a 500-char ID.
8. **Oversized String DoS**: Creating `/products/p_1` with `namaProduk` of 2,000 characters (`> 160`).
9. **Spoofed Kasir UID**: Kasir A creating `/transactions/trx_9` with `kasirUid: "uid_of_kasir_b"`.
10. **Client-Forged Timestamp**: Creating `/transactions/trx_9` with backdated `createdAt` instead of `request.time`.
11. **Orphaned Detail Write**: Creating `/transactions/nonexistent_trx/details/d_1` without a parent transaction.
12. **PII / Secret Scraping**: Kasir reading `/admin_secrets/fonnte` or listing `/staff` or deleting `/approval_history/h_1`.
