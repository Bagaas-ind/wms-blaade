# Inventory consistency invariants

These are domain rules that should remain true across product, inbound, outbound, and picking workflows.

1. A stock movement must identify the product, quantity, direction, actor, and timestamp.
2. Quantities must be positive; direction determines whether stock increases or decreases.
3. An outbound movement must not silently create negative available stock unless an explicitly designed backorder policy allows it.
4. A movement should be committed atomically with its corresponding inventory balance update.
5. Retrying a request must not duplicate a movement; use an idempotency strategy for operations that may be retried.
6. Historical movements should be auditable. Correct mistakes with a compensating movement rather than silently rewriting history.
7. Picking-list reservation and physical stock deduction must be clearly distinguished.
8. Authorization must be checked on the server for every stock mutation.

Use these invariants when reviewing service-layer logic, database transactions, and automated tests.
