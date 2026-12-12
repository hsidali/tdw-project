# 05: Account approval by managers

**What to build:** A manager chooses whether new holders in their institution need approval, and works through a list of pending accounts: approve, or reject with a reason. They can also suspend a holder.

**Blocked by:** 04

**Status:** done

- [x] The manager has an institution settings page where they switch the validation mode between `auto` and `manager`. The change is audit-logged and applies only to accounts created afterwards
- [x] The manager sees the accounts of their institution waiting for approval, and can approve one (it becomes `active`) or reject it with a required reason (it becomes `rejected`)
- [x] The manager can suspend and reactivate holder accounts of their institution
- [x] A manager never sees or acts on another institution's accounts
- [x] Every action is audit-logged
- [x] Tests cover approving, rejecting with and without a reason, a manager being refused another institution's account, and a suspended holder being unable to log in

## Comments

Done on branch `ticket-05-account-approval-by-managers`. Pages: `manager/settings` (validation mode), `manager/accounts` (pending list with approve / reject-with-reason, holders with suspend / reactivate). Abilities `institution.manage` and `account.moderate` (same institution, holders only) in `AccessPolicy`. Status transitions are locked and checked (409 otherwise). Review found a hole this ticket would have opened: a holder suspended while logged in kept their session, so `Application::dispatch` now drops the session of any account no longer `active`. Tests: `tests/ManagerAccountsTest.php`.
