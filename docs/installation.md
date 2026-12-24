# Installation guide

This guide adds the `bootstrap` layer of `yii2-framework/starter-frontend` to an application created from
[`yii2-framework/starter`][starter]. The package ships three layers, and a project takes one of them:

| Layer           | What it ships                                           | Guide                  |
| --------------- | ------------------------------------------------------- | ---------------------- |
| `bootstrap`     | Bootstrap 6 views, styles and scripts.                  | This guide.            |
| `inertia-react` | Inertia pages in React with Tailwind CSS and shadcn/ui. | [Inertia](inertia.md). |
| `inertia-vue`   | Inertia pages in Vue with Tailwind CSS and Flowbite.    | [Inertia](inertia.md). |

## Requirements

- An application built from `yii2-framework/starter` `^0.2`, which requires [`php-forge/scaffold`][scaffold] `^0.7.2`:
  its `remove` takes back what `add` wrote into `composer.json`. For an application created with `0.1`, see
  [Updating from 0.1](#updating-from-01).
- PHP `8.3` or later. On PHP 8.6 add `--ignore-platform-req=php` to the Composer commands until `ezyang/htmlpurifier`, a
  requirement of Yii 22.0, allows it.
- `npm` on the path: [`php-forge/foxy`][foxy] uses it to install Bootstrap 6 and the fonts. The Inertia layers also need
  Node.js `^20.19.0` or `>=22.12.0`; see their [guide](inertia.md#requirements).

## 1. Require the package

```bash
composer require yii2-framework/starter-frontend:^0.2
```

The package requires only the starter and Yii. What a layer needs comes with the layer in the next step, so nothing
specific to one layer is installed yet.

## 2. Add the `bootstrap` layer

```bash
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap          # shows the plan
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap --yes    # applies it
```

`add` changes `composer.json` and then writes the files of the layer:

- it lists the package in `extra.scaffold.allowed-packages` and records the layer in `extra.scaffold.layer`;
- it requires `php-forge/foxy`, `yii2-extensions/bootstrap6` and `yiisoft/yii2-jquery`, and allows the Foxy plugin in
  `config.allow-plugins`. A package or a setting the project already has keeps its value.

| Destination                                                     | Mode      | Note                                                                                       |
| --------------------------------------------------------------- | --------- | ------------------------------------------------------------------------------------------ |
| `resources/views/**`                                            | `replace` | The home, about, contact and error pages and the layout. Updated until you edit them.      |
| `src/assets/*`, `src/widgets/*`, `src/helpers/Params.php`       | `replace` | Asset bundles, widgets and the parameter reader the views use, in the `app\` namespace.    |
| `src/usecases/HealthAction.php`, `src/usecases/QuoteAction.php` | `replace` | The two routes the home page demonstrates: `/health` and `/quote`.                         |
| `public/css/*.css`, `public/js/*.js`                            | `replace` | Updated until you edit them.                                                               |
| `public/favicon.ico`                                            | `replace` | Updated until you replace it.                                                              |
| `config/extensions/frontend.php`                                | `replace` | Registers the glue class; see [What needs no configuration](#what-needs-no-configuration). |
| `package.json`                                                  | `append`  | Adds the npm packages of the three fonts; your entries stay.                               |
| `.gitignore`                                                    | `append`  | Adds `foxy.lock` and `node_modules`; your lines stay.                                      |

## 3. Install the requirements

```bash
composer update
```

`add` never runs Composer, so it ends by naming the new packages. `composer update` installs them and Foxy with them;
Foxy then merges the npm package of `yii2-extensions/bootstrap6` into `package.json` and installs Bootstrap 6 and the
fonts in `node_modules/`. Until this step the pages fail, because the files of the layer use classes that are not
installed yet. `add` also suggests `composer update --lock`; that option only refreshes the lock file and installs none
of the new packages, so run the full `composer update`.

## Parameters

The views read their texts and links from the application parameters. The layer sets a default for each one, and a value
in `config/params.php` of the project replaces it:

| Parameter                                                           | Default                                                      | Used for                                        |
| ------------------------------------------------------------------- | ------------------------------------------------------------ | ----------------------------------------------- |
| `app.brand`                                                         | `My Company`                                                 | Name beside the logo.                           |
| `app.description`                                                   | `My Company application, built on Yii 22.0 and Bootstrap 6.` | Default meta description and the about page.    |
| `app.homeLabel`                                                     | `My Company home page`                                       | Accessible name of the logo link.               |
| `app.license`, `app.owner`                                          | `BSD-3-Clause`, `My Company`                                 | Footer.                                         |
| `links.changelog`, `links.docs`, `links.framework`, `links.upgrade` | Yii 22.0 addresses                                           | Links of the home page and the footer.          |
| `server.host`, `server.port`                                        | `localhost`, `8080`                                          | Address shown in the commands of the home page. |

## What needs no configuration

The layer writes one configuration file, `config/extensions/frontend.php`, which `config/web.php` of the starter merges
by itself. It adds the glue class of this package to the application `bootstrap` list, so Yii runs it on every web
request. The class:

- sets the default parameters above, without replacing one the application defines;
- sets the `@npm` alias to `<project>/node_modules`, unless the application defines it;
- registers the jQuery client scripts of the core validators and widgets;
- gives the Bootstrap 6 `ActiveForm` its client script, unless the application defines that class in the container;
- serves the minified Bootstrap 6 bundles, unless the application configures those bundles itself.

Nothing is added to `config/web.php`. To change one of these settings, configure it in the application; the class leaves
a configured setting alone. The console application does not run the class: nothing it does concerns a console command.

## Account links

The layer ships no account pages. An extension that brings accounts, such as [`yii2-extensions/user`][user], renders its
own and declares their routes in `app\usecases\shared\view\AccountRoutes`; the [configuration reference][account-links]
of the starter shows how. The menu follows each route:

| Route    | What the menu shows when it is declared                                                          |
| -------- | ------------------------------------------------------------------------------------------------ |
| `signup` | The "Sign up" button, for guests.                                                                |
| `login`  | The "Login" link, for guests.                                                                    |
| `index`  | The "Users" entry, for signed-in visitors who hold the permission declared as `indexPermission`. |
| `logout` | The "Logout" button of a signed-in visitor, with the `username` of the identity when it has one. |

A route that is not declared is `null` and has no link, so a project without accounts shows none.

## Removing the layer

```bash
vendor/bin/scaffold remove yii2-framework/starter-frontend --yes
vendor/bin/scaffold prune --force
composer remove yii2-framework/starter-frontend
```

`remove` takes the package out of `allowed-packages` and the layer out of `extra.scaffold.layer`. The files of the layer
become orphans, and `prune --force` deletes the ones you did not edit. Run it before `composer remove`: until then
`config/extensions/frontend.php` still registers the glue class, and once the package is gone every web request fails
with `Failed to instantiate component or class`. The starter ships no pages, so add another frontend layer or write the
views: until then every page answers with an error.

What stays, for you to review:

- the lines added to `.gitignore` and the entries of `package.json`, which Foxy also changes;
- the requirements and the plugin permission the layer added to `composer.json`; `remove` names each one. Take them out
  with `composer remove php-forge/foxy yii2-extensions/bootstrap6 yiisoft/yii2-jquery` when nothing else uses them.

## Updating from 0.1

Version `0.2` goes with `yii2-framework/starter` `^0.2`, which has no accounts, no views and no debugger. The account
pages leave the layers too, and the files under `config/bootstrap/`, `config/container/` and `config/modules/` become
`config/extensions/frontend.php`. The starter never overwrites `config/web.php` and `config/console.php`, and the old
ones do not read `config/extensions/`, so take the new ones by hand:

```bash
composer require yii2-framework/starter:^0.2 yii2-framework/starter-frontend:^0.2
vendor/bin/scaffold diff config/web.php > web.diff       # your changes, kept to apply them again afterwards
vendor/bin/scaffold diff config/console.php > console.diff
vendor/bin/scaffold reapply config/web.php --force
vendor/bin/scaffold reapply config/console.php --force
vendor/bin/scaffold prune                                # lists the files that no package ships anymore
vendor/bin/scaffold prune --force
```

The two `reapply` commands replace both files: the saved `diff` outputs, or the history of your repository, are what is
left of your own changes to them. Between the first command and the two `reapply`, the pages fail, because the old
`config/web.php` names the debugger, which is not installed anymore. With an Inertia layer, run `npm run build` at the
end.

`prune --force` deletes the account pages, forms, model and migrations of `0.1` you did not edit; the files you edited
stay, but nothing links to them. An application that uses those accounts adds an extension that brings its own, such as
`yii2-extensions/user`, and moves the accounts itself: the update does not touch the `user` table.

## Moving from `yii2-framework/starter-bootstrap`

This package was named `yii2-framework/starter-bootstrap` before it shipped layers. A project that took it moves to the
`bootstrap` layer with:

```bash
vendor/bin/scaffold remove yii2-framework/starter-bootstrap --yes
composer remove yii2-framework/starter-bootstrap --no-update
composer require yii2-framework/starter:^0.2 yii2-framework/starter-frontend:^0.2
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=bootstrap --yes
composer update
```

The old package requires the starter `^0.1`, so it leaves the requirements before Composer resolves `^0.2`. Then follow
[Updating from 0.1](#updating-from-01) for the two `reapply` commands.

The files of the old package become orphans for a moment, and the layer takes them back with the same content; the layer
also adds `config/extensions/frontend.php` and the font entries of `package.json`. Edited files stay yours, as on any
update.

[account-links]: https://github.com/yii2-framework/starter/blob/main/docs/configuration.md#account-links
[foxy]: https://github.com/php-forge/foxy
[scaffold]: https://github.com/php-forge/scaffold
[starter]: https://github.com/yii2-framework/starter
[user]: https://github.com/yii2-extensions/user
