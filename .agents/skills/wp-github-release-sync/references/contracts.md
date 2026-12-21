# Sync contracts

## Payload

Use explicit versioned JSON. Representative fields:

```json
{
  "schema_version": 1,
  "repository": "owner/repository",
  "release_id": "123456789",
  "product": "product-key",
  "tag": "v1.2.3",
  "target_sha": "full-commit-sha",
  "created_at": "2026-08-22T00:00:00Z",
  "published_at": "2026-08-22T00:05:00Z",
  "updated_at": "2026-08-22T00:06:00Z",
  "source_url": "https://github.com/owner/repository/releases/tag/v1.2.3",
  "prerelease": false,
  "body": "Exact GitHub release Markdown"
}
```

Reject unknown schema versions, missing required fields, invalid URLs/timestamps, non-allowlisted repositories, repository/product mismatches, and release IDs that are not losslessly representable as strings.

## Safe response

Return:

```json
{
  "post_id": 123,
  "edit_url": "https://example.com/wp-admin/post.php?post=123&action=edit",
  "status": "draft",
  "candidate_url": "https://example.com/changelog/product-1-2-3/",
  "result": "created"
}
```

`result` is `created`, `updated`, or `unchanged`. Do not echo credentials, request headers, exact private response bodies, stack traces, or database errors.

## Receiver algorithm

1. Authenticate token and required scope before parsing expensive content.
2. Validate and normalize every field.
3. Validate mapping against server-owned configuration.
4. Acquire a short lock for the immutable identity.
5. Find by repository plus release ID; optionally reconcile the separately indexed repository plus tag identity.
6. Create a draft or refresh protected fields.
7. Compare canonical protected values to return `unchanged` without unnecessary writes.
8. Mark changed published posts for editorial re-review without changing status or human fields.
9. Release the lock and return the safe response.

## Workflow caller skeleton

```yaml
on:
  release:
    types: [published, edited]
  workflow_dispatch:
    inputs:
      release_id:
        required: true
        type: string

jobs:
  changelog:
    uses: owner/public-action-repo/.github/workflows/sync-release.yml@FULL_COMMIT_SHA
    with:
      release-id: ${{ format('{0}', github.event.release.id || inputs.release_id) }}
      product-key: product-key
    secrets:
      wordpress-url: ${{ secrets.CHANGELOG_WORDPRESS_URL }}
      wordpress-token: ${{ secrets.CHANGELOG_WORDPRESS_TOKEN }}
```

Adjust secret names to the called workflow's literal `on.workflow_call.secrets` contract.
