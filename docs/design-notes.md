# Design notes (2026-12-04)

- **Retail volume only.** Input is `cp_sales` rows (order reference, positive cents). No table or config key exists for fees, enrolment, recruitment or returns. `PlanGuard` rejects such keys (regex over every nested key) and any unknown key.
- **Integer money, basis-point rates.** `floor(volume * bps / 10000)` once per payee and level (UNI-006), so totals are reproducible and never float-rounded.
- **Pure plans, thin engine.** Plans take a `PeriodContext` (genealogy snapshot, personal volume per distributor, binary carry-in) and return lines plus carry. The engine loads data, runs a plan, and either reports (dry run) or persists (finalize).
- **Unilevel: no compression.** An unqualified sponsor earns nothing and levels are not shifted. Compression is a v0.2 option.
- **Binary:** legs count the whole binary subtree; own sales never count in own legs. Unqualified distributors keep their volume. Matched volume is consumed even when the cap limits the payout. Carry is stored per finalized period and read from the latest earlier one.
- **Hybrid:** unilevel plus a rank bonus (rate on group volume = all sponsor-downline retail volume, any depth). Highest satisfied rank is chosen by largest group threshold, independent of list order.
- **Runs:** unique (period, plan); in-order finalization; config snapshot stored with each run.
- **Refunds:** excluded when `refunded_at` is before the period end. Refunds after finalization are not clawed back in v0.1.
- **Back office:** plain Blade with inline CSS, no Vite or npm, so a fresh `composer require` renders (lesson from BlockCraft). Admin pages need a host-defined Gate; denied otherwise. Cool blue/teal palette, light and dark, no brown.
- **Tests:** 17 JSON fixtures (one per plan rule) + feature tests for run, guard and genealogy rules + `RuleCoverageTest` enforcing coverage of `RuleCatalog`.
