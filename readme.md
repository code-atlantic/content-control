# Content Control

Content Control is a lightweight and powerful plugin that allows you to take complete control of your website’s content by restricting access to pages/posts to logged in users, specific user roles or to logged out users.

Feel free to browse the code and make suggestions/requests. Thanks!

## Login & Back

In the restriction editor, choose **Protection → Redirect → Login & Back** to send guests to sign in and return to the requested page. Under **When the visitor is already logged in**, choose what happens if their account still doesn't meet the rule. The choice applies to both individual pages and archives using Login & Back in that restriction.

New restrictions show the denial message on a 403 page. You can override the message, send visitors to the home page or a custom URL, or keep redirecting to login so they can switch accounts. Choose a destination those visitors can view. Existing restrictions keep their login redirect until you change it.

## Getting Started

### Downloading And Using As A Plugin

To use this plugin, this repo can be downloaded as a zip and installed as-is as a WordPress plugin. Once installed and activated, Go to wp-admin > Appearance > Menus and edit your menu.

### Getting Set Up For Development

Use Node.js 24 (at least 24.15), npm, and Composer. The PHP development tools require PHP 8.3 or later. From the repository root, run the following commands.

```sh
nvm use
npm ci
composer install
npm run build
```

Run `npm start` to watch for asset changes. Run `npm run test:unit` for the JavaScript tests and `composer test:unit` for the PHP unit suite. Use a separate clean checkout for `npm run release:build` because that command installs production PHP dependencies only.

### Workspace commands

Run these from the repository root with npm. TypeScript project references determine build order.

-   `npm run build:tsc` compiles all ten TypeScript packages.
-   `npm run build:types` emits declarations only.
-   `npm run clean:packages` removes generated package builds and TypeScript caches.
-   `npm run lint:packages` lints workspace source files without scanning generated declarations.

## Built With

-   [SASS](https://sass-lang.com) - The CSS pre-processor we use. We use the SCSS syntax.

## Deployment

This plugin publishes from a same-repository `release/X.Y.Z` pull request into
`master`. The publication gate validates the proposed merge and builds a release
candidate. After an authorized merge, one verified ZIP is published to GitHub
and WordPress.org, then a back-sync pull request is opened against `develop`.

Metadata-only updates use a `wordpress-org/<topic>` pull request into `master`
and may only change `readme.txt` and `.wordpress-org/`.

### Rolling releases

1. Wait for the release tests and publication gate to pass. Merge the release
   PR into `master` using a maintainer account. Use a merge commit or squash
   to keep the version change together. A merge made with the built-in
   `GITHUB_TOKEN` will not trigger another push workflow.
2. Check **Publish approved release PR** for the exact merge SHA. The workflow
   matches the pushed commit to a merged PR and checks the source repository,
   branch, merger permissions, version and tag before publishing. An unmatched
   push publishes nothing. Metadata PRs go through a separate file allowlist.
3. Confirm the GitHub release ZIP, WordPress.org tag and update availability.
   Merge the back-sync PR into `develop` before starting the next release.

If the merge was missed, run **Publish approved release PR** manually on
`master` with the merged PR number while it is still the branch tip. Check
which steps already completed before retrying. Never move an existing tag.
Metadata-only retries use the `retry_approved_readme_assets_pr` repository
dispatch event with `pull_request_number` in the client payload.

## Contributing

Community made feature requests, patches, localizations, bug reports, and contributions are always welcome and are crucial to ensure Content Control continues to grow.

When contributing please ensure you follow the guidelines below so that we can keep on top of things.

Please Note: GitHub is not intended for support based questions. For those, please use the [support forums](https://wordpress.org/plugins/content-control/).

### Creating Issues

-   If you have any bugs or feature requests, please [create an issue](https://github.com/JunglePlugins/Content-Control/issues/new)
-   For bug reports, please clearly describe the bug/issue and include steps on how to reproduce it
-   For feature requests, please clearly describe what you would like, how it would be used, and example screenshots (if possible)

### Pull Requests

-   Ensure you stick to the [WordPress Coding Standards](https://codex.wordpress.org/WordPress_Coding_Standards)
-   When committing, reference your issue (if present) and include a note about the fix
-   Submit normal feature, fix, and maintenance pull requests to `develop`
-   Reserve `master` for same-repository `release/X.Y.Z` and `wordpress-org/<topic>` publication pull requests
-   We are trying to ensure that every function is documented well and follows the standards set by phpDoc going forward

## Versioning

We use [SemVer](http://semver.org/) for versioning. For the versions available, see [the releases in this repository](https://github.com/JunglePlugins/Content-Control/releases).

## Developers

-   Daniel Iser - Lead Developer

See also [the list of contributors](https://github.com/JunglePlugins/Content-Control/graphs/contributors) who participated in this project.

## License

This project is licensed under the GPLv3 License.

## Support

This is a developer's portal for Content Control and **should not** be used for support. Please [create a support ticket here](https://wordpress.org/plugins/content-control/).

## v2 Development Guide Updates

### Requirements

-   Composer
-   Node >16 / NPM

### Install & use appropriate version of Node.js via NVM

```bash
nvm use
```

### Install project dependencies

```bash
# install lerna
npm install -g lerna

# install deps
npm i && composer install
```

### Build assets

```bash
npm run build
```

### Start asset watcher & build routines

```bash
npm run start # Normal
npm run start:hot # Hot module loading via @wordpress/env & Gutenberg plugin.
```

### Optionally install `wp-env` dev environment

This allows very quick creation of a working development environment using docker.

`npm i -g @wordpress/env`
