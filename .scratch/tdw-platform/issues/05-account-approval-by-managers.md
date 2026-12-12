# 05: Account approval by managers

**What to build:** A manager chooses whether new holders in their institution need approval, and works through a list of pending accounts: approve, or reject with a reason. They can also suspend a holder.

**Blocked by:** 04

**Status:** ready-for-agent

- [ ] The manager has an institution settings page where they switch the validation mode between `auto` and `manager`. The change is audit-logged and applies only to accounts created afterwards
- [ ] The manager sees the accounts of their institution waiting for approval, and can approve one (it becomes `active`) or reject it with a required reason (it becomes `rejected`)
- [ ] The manager can suspend and reactivate holder accounts of their institution
- [ ] A manager never sees or acts on another institution's accounts
- [ ] Every action is audit-logged
- [ ] Tests cover approving, rejecting with and without a reason, a manager being refused another institution's account, and a suspended holder being unable to log in
