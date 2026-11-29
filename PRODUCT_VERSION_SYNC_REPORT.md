# DigiStore Product Version Sync Report

## Ownership

`digistore_sync_canonical_product_version()` is the single canonical version synchronization service.

## Selection policy

1. Normalize optional `v` prefixes.
2. Reject invalid or empty versions.
3. Use `dsd_latest()` and PHP `version_compare()`.
4. Set `_product_version` to a higher valid release.
5. Never lower a current version merely because a later release date belongs to a lower semantic version.
6. If no releases exist, preserve manual `_product_version`.
7. Release removal does not automatically delete the preserved manual/current version.

## Save safety

`digistore_ppo_save()` now:

- ignores omitted `dsp[product_version]`;
- clears or updates manual versions only when no releases exist;
- does not overwrite release-managed versions;
- preserves metadata during partial REST/classic saves.
