# PawCare booking V3 — patch

Extract into existing project root, not into a new Laravel project. Includes seven changed/new source files; no .env, database migration, payment controller, OAuth, layout, or original global CSS changes.

1. Backup project (and production database before operational changes). Review git status.
2. unzip -o /mnt/c/Users/Public/pawcare-booking-v3.zip -d ~/perkuliahan/pawcare
3. docker compose up -d --build --force-recreate app
4. docker compose exec app php artisan optimize:clear
5. docker compose exec app php artisan view:cache
6. Test locally before pushing. Verify the Railway schema repair from the previous update is applied separately.

Checks: select both categories and their packages; edit incomplete profiles; change dates; verify available/full/duplicate hotel dates and grooming slots; check long-coat estimate; confirm checkout and Midtrans sandbox; try back navigation, validation error and mobile layout. Confirm two customers cannot reserve last available capacity. Review existing bookings before production rollout.

Availability excludes completed, cancelled, rejected and soft-deleted rows (if deleted_at exists). Pending reservations still count; automatic expiration/reconciliation is not implemented. Hotel capacity is shared across packages (config/booking.php), not per room type. Existing date rules retained; no database rows deleted. The reason for the screenshot's particular date cannot be confirmed without production booking rows. All package names/prices/descriptions remain from DB. Existing non-cat pets are supported as before; no species policy change.

Validation: PHP syntax of changed backend files and JS syntax checked. No Laravel runtime, Blade compiler, browser screenshot, Railway, OAuth or Midtrans end-to-end verification in this environment. No production deployment performed.
