<!-- markdownlint-disable MD041 -->
<p align="center">
    <picture>
        <source media="(prefers-color-scheme: dark)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_dark.svg">
        <source media="(prefers-color-scheme: light)" srcset="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg">
        <img src="https://www.yiiframework.com/image/design/logo/yii3_full_for_light.svg" alt="Yii Framework" width="80%">
    </picture>
    <h1 align="center">Starter Frontend</h1>
    <br>
</p>
<!-- markdownlint-enable MD041 -->

<p align="center">
    <a href="https://github.com/yii2-framework/starter-frontend/actions/workflows/build.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-frontend/build.yml?style=for-the-badge&label=PHPUnit&logo=github" alt="PHPUnit">
    </a>
    <a href="https://codecov.io/github/yii2-framework/starter-frontend" target="_blank">
        <img src="https://img.shields.io/codecov/c/github/yii2-framework/starter-frontend.svg?style=for-the-badge&logo=codecov&logoColor=white&label=Coverage" alt="Coverage">
    </a>
    <a href="https://dashboard.stryker-mutator.io/reports/github.com/yii2-framework/starter-frontend/main" target="_blank">
        <img src="https://img.shields.io/endpoint?style=for-the-badge&url=https%3A%2F%2Fbadge-api.stryker-mutator.io%2Fgithub.com%2Fyii2-framework%2Fstarter-frontend%2Fmain" alt="Mutation Testing">
    </a>
    <a href="https://github.com/yii2-framework/starter-frontend/actions/workflows/static.yml" target="_blank">
        <img src="https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-frontend/static.yml?style=for-the-badge&label=PHPStan&logo=github" alt="PHPStan">
    </a>
</p>

<p align="center">
    <strong>Frontend layers for applications built from <code>yii2-framework/starter</code></strong><br>
    <em>Pick one layer: Bootstrap 6 views, or Inertia pages in React or Vue, wired without a line of configuration</em>
</p>

## How it works

This package is a [`php-forge/scaffold`][scaffold] provider for the frontend of an application built from
[`yii2-framework/starter`][starter]. It ships its files only through named layers, and a project takes one of them:

| Layer           | What it ships                                           | Needs |
| --------------- | ------------------------------------------------------- | ----- |
| `bootstrap`     | Bootstrap 6 views, styles and scripts.                  | `npm` |
| `inertia-react` | Inertia pages in React with Tailwind CSS and shadcn/ui. | `npm` |
| `inertia-vue`   | Inertia pages in Vue with Tailwind CSS and Flowbite.    | `npm` |

`scaffold.json` declares everything a layer brings, so nothing about it is written anywhere else. The `bootstrap` layer:

- extends the starter, which ships no pages: the layer owns the home, about, contact and error pages and the layout.
  Everything else, the actions, the contact form and the configuration, stays the base's;
- copies the views of those pages under `resources/views`, written with the Bootstrap 6 widgets and named as the starter
  names them; the asset bundles, widgets and two demonstration actions under `src`; the stylesheets and scripts under
  `public/css` and `public/js`; the favicon; two lines for `.gitignore`; and the npm packages of the fonts in
  `package.json`;
- adds `config/extensions/frontend.php`, the one configuration file of the layer, which `config/web.php` of the starter
  merges by itself. It registers the glue class of this package in the application `bootstrap` list. The class sets the
  default parameters the views read, the `@npm` alias, the jQuery client scripts, the client script of the Bootstrap 6
  form and the minified Bootstrap bundles. A setting the application already configures is left as it is;
- requires `yii2-extensions/bootstrap6`, `yiisoft/yii2-jquery` and [`php-forge/foxy`][foxy], and allows the Foxy plugin,
  which installs Bootstrap 6 and the three self-hosted fonts in `node_modules/`.

The `inertia-react` and `inertia-vue` layers share one renderer and one glue class, and differ only in the client:

- they extend the starter too, and keep its actions, contact form and configuration;
- they add `InertiaViewRenderer`, which renders every view of the starter as a page component of the client, the root
  view, the client sources under `resources/js`, `vite.config.js` and the npm packages in `package.json`;
- their `config/extensions/frontend.php` binds that renderer, adds the Inertia and Vite panels to the debugger of a
  project that has one, and registers the glue class: it sets up the `inertia` and `vite` components, the shared props
  and the asset version, and loads the client from the Vite development server while `npm run dev` runs, from the build
  otherwise;
- they require [`yii2-extensions/inertia`][inertia], [`php-forge/vite`][vite] and Foxy, and add
  `npm run build --if-present` to `post-install-cmd` and `post-update-cmd`, so `composer install` and `composer update`
  build the client.

No layer ships account pages: they belong to the extension that brings the accounts, such as
[`yii2-extensions/user`][user], which renders its own. Every layer links to the account routes such an extension
declares, and shows no account link in a project without one.

## Quick start

Start from an application created with `yii2-framework/starter`, which brings `php-forge/scaffold` `^0.7.2`, then add a
layer, `bootstrap`, `inertia-react` or `inertia-vue`:

```bash
composer require yii2-framework/starter-frontend:^0.2
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap          # shows the plan
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap --yes    # applies it and writes the files
composer update
```

`add` writes the requirements and the plugin permission of the layer into `composer.json`; `composer update` installs
them, and Foxy then installs the npm packages. Foxy needs `npm` on the path. The
[installation guide](https://github.com/yii2-framework/starter-frontend/blob/main/docs/installation.md) has the details
and how to take the layer out again; the
[Inertia guide](https://github.com/yii2-framework/starter-frontend/blob/main/docs/inertia.md) covers the build, the
development server and what the two Inertia layers configure.

## Documentation

- 📚 [Installation Guide](https://github.com/yii2-framework/starter-frontend/blob/main/docs/installation.md)
- ⚡ [Inertia Guide](https://github.com/yii2-framework/starter-frontend/blob/main/docs/inertia.md)
- 🧪 [Testing Guide](https://github.com/yii2-framework/starter-frontend/blob/main/docs/testing.md)

## AI assistance

AI agents: read the [documentation index](https://yii2-framework.github.io/docs/llms.txt) and fetch the Markdown version
of a page by appending `index.md` to its URL. The
[AI agents guide](https://yii2-framework.github.io/docs/project/ai-agents/) covers skill installation, client setup and
verification.

- 🧭 [`yii2-framework` skill](https://yii2-framework.github.io/docs/guide/skills/yii2-framework/): Yii 22.0 application
  conventions.

`composer install` synchronizes the skills of the trusted packages listed in `skills.json` into `.agents/skills`, with a
link at `.claude/skills`.

The hosted documentation covers Yii 22.0. If it does not match the installed revision or is unavailable, use the
[repository guides](#documentation), the source PHPDoc and the [changelog](CHANGELOG.md).

## Package information

[![PHP](https://img.shields.io/badge/%3E%3D8.3-777BB4.svg?style=for-the-badge&logo=php&logoColor=white)](https://www.php.net/releases/8.3/en.php)
[![Yii 22.0.x](https://img.shields.io/badge/22.0.x-0073AA.svg?style=for-the-badge&logo=yii&logoColor=white)](https://github.com/yiisoft/yii2/tree/22.0)

## Project status

[![PHPStan Level Max](https://img.shields.io/badge/PHPStan-Level%20Max-4F5D95.svg?style=for-the-badge&logo=github&logoColor=white)](https://github.com/yii2-framework/starter-frontend/actions/workflows/static.yml)
[![Quality](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-frontend/quality.yml?style=for-the-badge&label=Quality&logo=github)](https://github.com/yii2-framework/starter-frontend/actions/workflows/quality.yml)

## Security

[![OpenSSF Scorecard](https://api.scorecard.dev/projects/github.com/yii2-framework/starter-frontend/badge?style=for-the-badge)](https://scorecard.dev/viewer/?uri=github.com/yii2-framework/starter-frontend)
[![Zizmor](https://img.shields.io/github/actions/workflow/status/yii2-framework/starter-frontend/security.yml?style=for-the-badge&label=Zizmor&logo=github)](https://github.com/yii2-framework/starter-frontend/actions/workflows/security.yml)

## Built with AI

[![Built with Claude Code](https://img.shields.io/badge/Built%20with-Claude%20Code-D97757.svg?style=for-the-badge&logo=claude&logoColor=white)](https://claude.com/claude-code)
[![Built with Codex](https://img.shields.io/badge/Built%20with-Codex-10A37F.svg?style=for-the-badge&logo=openaigym&logoColor=white)](https://openai.com/codex)
[![Reviewed by CodeRabbit](https://img.shields.io/badge/Reviewed%20by-CodeRabbit-FF570A.svg?style=for-the-badge&logo=coderabbit&logoColor=white)](https://www.coderabbit.ai)

## Our social networks

[![Follow on X](https://img.shields.io/badge/-Follow%20on%20X-1DA1F2.svg?style=for-the-badge&logo=x&logoColor=white&labelColor=000000)](https://x.com/Terabytesoftw)
[![Follow on Facebook](https://img.shields.io/badge/-Follow%20on%20Facebook-1877F2.svg?style=for-the-badge&logo=facebook&logoColor=white&labelColor=000000)](https://www.facebook.com/wilmer.arambula.9)
[![Join our Subreddit](https://img.shields.io/badge/-Join%20our%20Subreddit-FF4500.svg?style=for-the-badge&logo=reddit&logoColor=white&labelColor=000000)](https://www.reddit.com/r/Yii2/)
[![Join on Telegram](https://img.shields.io/badge/-Join%20on%20Telegram-26A5E4.svg?style=for-the-badge&logo=telegram&logoColor=white&labelColor=000000)](https://t.me/yii_framework_in_english)

## License

[![License](https://img.shields.io/badge/License-BSD--3--Clause-brightgreen.svg?style=for-the-badge&logo=opensourceinitiative&logoColor=white&labelColor=555555)](LICENSE)

[foxy]: https://github.com/php-forge/foxy
[inertia]: https://github.com/yii2-extensions/inertia
[scaffold]: https://github.com/php-forge/scaffold
[starter]: https://github.com/yii2-framework/starter
[user]: https://github.com/yii2-extensions/user
[vite]: https://github.com/php-forge/vite
