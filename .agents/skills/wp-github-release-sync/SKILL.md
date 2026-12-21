---
name: wp-github-release-sync
description: Implement or review secure GitHub Release to WordPress synchronization, including reusable workflows, scoped bearer tokens, repository mappings, idempotent REST upserts, retries, edits, backfills, and secret rotation. Use when release automation or historical release import is in scope.
license: proprietary
metadata:
  version: "1.0.0"
  category: wordpress-development
  tags: wordpress, github-actions, releases, rest-api, security
---

# GitHub Release to WordPress Sync

Implement a release-driven delivery path that remains functional while unrelated services are offline.

## Workflow

1. Inspect the receiver's REST contract, identity mode, repository allowlist, and credential mechanism before editing callers.
2. Keep the central reusable workflow in a public, versioned action/workflow repository when private callers must consume it.
3. Trigger callers on `release.published`, `release.edited`, and `workflow_dispatch` with a release ID.
4. Resolve the selected release, normalize its ID to a string, and preserve the event/input fallback order.
5. Send repository full name, release ID, mapped product key, tag, target SHA, created/published/updated timestamps, release URL, prerelease flag, and exact release body.
6. Authenticate with a revocable plugin-owned bearer token scoped only to the release upsert route. Never log it.
7. Upsert by the configured immutable identity, always defaulting to draft creation. Return only safe result fields and add the WordPress edit link to the job summary.
8. Fail the sync job visibly without deleting, undoing, or invalidating the GitHub release.

Read [references/contracts.md](references/contracts.md) when implementing the payload, receiver, backfill, or token lifecycle.

## Caller safety

- Pin reusable workflows/actions to a full commit SHA. A version tag may be documented for humans but is not an immutable caller reference.
- Map only secrets declared by `on.workflow_call.secrets`; do not use `secrets: inherit`.
- Store production credentials in a protected organization environment and request that environment in the called job.
- Apply `::add-mask::` before any value could reach logs. Do not print response bodies on failure; extract a safe error code/message.
- Validate repository/product mapping in the caller and receiver. Treat payload fields and action outputs as untrusted.
- Use concurrency or receiver-side locking so simultaneous edited/published deliveries cannot create duplicates.

## Backfill and rotation

- Backfill is an explicit tool, not an activation side effect. It paginates provider releases and calls the same upsert contract.
- Dry-run first. Report creates, updates, unchanged entries, skips, and errors without publishing.
- Token rotation should issue a new token, allow an overlap window, revoke the old token explicitly, and list direct links to each connected repository's Actions secret page. Never attempt to write repository secrets unless explicitly authorized and supported by credentials already in scope.
- Keep connected repositories in validated configuration so onboarding, health checks, and rotation can produce an actionable inventory.

## Verification

Test signed-in and anonymous requests, expired/revoked/wrong-scope tokens, malformed JSON, invalid mappings, create/update/unchanged outcomes, concurrent retries, published-post preservation, edited-release re-review, masked failures, job summaries, manual retries, private repositories, and operation with every optional service disabled.
