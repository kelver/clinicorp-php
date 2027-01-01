# Prompt: review a project that uses this package

Open a session in the consuming project and paste the block below.

```text
This project uses kelver/clinicorp-php. The package moved to 1.0.0, which follows
the official Clinicorp API and breaks the earlier dev-main API.

First read, inside vendor/ or the package repository: UPGRADE.md, CHANGELOG.md and
docs/api-reference.md. Then review this project and report what must change,
with file and line, before editing anything.

Check each of these:
1. Version constraint: replace "dev-main" with "^1.0" and update the lock file on a branch.
2. Calls that build the old DTOs or use ->items: switch to named arguments and plain arrays.
3. confirm(), cancel(), changeStatus(): there is no success flag. They return the
   affected appointments; an empty list means nothing changed.
4. create() and createOnlineScheduling(): success only when $result[0]->id is set.
   Handle UnexpectedResponseException, and never retry a write without checking.
5. A professional filter on the agenda: the API has none. Filter by dentistId locally.
6. includeCanceled now works: review filters, counters and reports that assumed
   canceled items never arrived.
7. Appointment status: agenda items expose statusId, not a status text.
8. scheduleToId / scheduleToType are only for booking by chair. Do not put a
   professional id there.
9. Appointment category: send categoryId. A category color is ignored by the API.
10. Schedule occupation is always grouped by month, even for a one-day range.
11. Goals (missGoals, salesGoals) now include unit-wide goals unless
    onlyClinicGoals is true.
12. Tests with fake transports or mocks: rewrite the fixtures to the documented
    response shapes, otherwise they keep passing against behavior that no longer exists.
13. Logs: look for TypeError coming from confirm, cancel or changeStatus in the
    old version. The change may have been applied even though the app saw an error.

Finish with a plan ordered by risk, then wait for approval.
```

## After the review

Validate the package against the account, read-only, from its repository:

```bash
php examples/live-check.php
```

It needs `CLINICORP_USERNAME`, `CLINICORP_TOKEN` and `CLINICORP_SUBSCRIBER_ID` in the environment, prints field names only, and performs no writes.
