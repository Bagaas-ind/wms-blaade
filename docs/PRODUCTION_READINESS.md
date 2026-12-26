# Production readiness checklist

## Inventory correctness
- [ ] Verify inbound and outbound operations use database transactions.
- [ ] Test concurrent updates to the same product.
- [ ] Test insufficient-stock behavior and boundary quantities.
- [ ] Verify duplicate submissions cannot create duplicate movements.
- [ ] Confirm picking reservations are distinct from completed stock deductions.

## Access control and audit
- [ ] Test each role against every inventory mutation endpoint.
- [ ] Verify users cannot access another warehouse's records unless authorized.
- [ ] Record actor and reason for sensitive stock adjustments.
- [ ] Confirm audit records cannot be edited by ordinary users.

## Operations
- [ ] Configure production secrets outside source control.
- [ ] Run migrations against a backed-up database.
- [ ] Configure queue, mail, and scheduled task workers as required.
- [ ] Test backup restoration, not only backup creation.
- [ ] Document rollback and incident procedures.

Do not label the system production-ready until these checks have been executed and recorded.
