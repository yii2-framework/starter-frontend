# Testing

This package is not an application, so its suite builds one: the classes, migrations, parameters and RBAC files of
`yii2-framework/starter` installed in `vendor/`, with the files of a layer and the glue class it registers. The
`bootstrap` layer and both Inertia layers are tested this way.

## Run the checks

```bash
composer tests            # PHPUnit
composer static           # PHPStan
composer ecs-check        # coding standard
composer check-dependencies
composer mutation-static  # Infection with PHPStan
```

The suite needs a starter whose `config/web.php` reads the `config/bootstrap/` extension point, whose `ErrorAction`
hands `AJAX` requests to the bound renderer, and whose `Navigation` has `accountRoutes()`.

PCOV instruments only `lib/` by default, so line coverage of the layers needs its directory set to the repository, as
the `build` workflow does:

```bash
php -d pcov.enabled=1 -d pcov.directory=. -d 'pcov.exclude=~vendor~' -d opcache.enable_cli=0 \
    vendor/bin/phpunit --coverage-text
```

The `assets` workflow builds the client of each Inertia layer: it lays `layers/inertia` and the layer out in
`runtime/assets/<layer>` as a project receives them, with the images of the starter, and runs `npm install` and
`npm run build` there. The same commands run locally after `composer install`:

```bash
mkdir -p runtime/assets/inertia-react/public
cp -R vendor/yii2-framework/starter/public/images runtime/assets/inertia-react/public/
cp -R layers/inertia/. layers/inertia-react/. runtime/assets/inertia-react/
cp layers/inertia-react/stubs/package.json layers/inertia-react/stubs/vite.config.js runtime/assets/inertia-react/
npm install --prefix runtime/assets/inertia-react
npm run build --prefix runtime/assets/inertia-react
```

## How the suite works

- `tests/support/config.php` describes the application. Its base path is `layers/bootstrap`, so `resources/views` and
  `src` are the files of the layer; everything else comes from the starter. Its `bootstrap` list is the one
  `layers/bootstrap/config/bootstrap/frontend.php` returns, as in a project.
- `autoload-dev` maps `app\` to `src` of both layers and of the installed starter, in that order: the starter does not
  autoload its classes from `vendor/`, because a project receives a copy of them.
- `tests/support/WebTestCase.php` dispatches each request to a new application inside the test process and returns the
  response. Every test class starts with an empty `runtime/tests` directory and a SQLite database migrated with the
  starter's migrations.
- CSRF is not checked, the cookie validation key is fixed and mail goes to `runtime/tests/mail`.
- Infection runs several test processes at once and gives each one a `TEST_TOKEN`; the suite then uses
  `runtime/tests-<token>`, so the processes never share a database.
- The bundles that publish npm packages (Bootstrap 6 and the fonts) are switched off: this repository installs no npm
  package. A project gets them through Foxy; see the [installation guide](installation.md).
- `yii2-extensions/bootstrap6` and `yiisoft/yii2-jquery` are development requirements here: a project gets them from the
  `composer` section of the layer. `composer-require-checker.json` lists the five classes of those packages the glue
  class uses, for that reason.
- `tests/support/InertiaTestCase.php` runs the starter with an Inertia layer: the base path is the layer, the
  `bootstrap` list and the renderer binding come from its fragments, and the web root is `runtime/tests/webroot`, where
  each test writes the build manifest, or `hot`, as Vite would. `yii2-extensions/inertia` and `php-forge/vite` are
  development requirements for the same reason as above, and `composer-require-checker.json` lists the classes the glue
  class uses from them and from `yii2-extensions/debug`.
- `InertiaWorkerTest` serves several requests of two visitors with one `yii2-extensions/psr-bridge` application, as
  FrankenPHP in worker mode and RoadRunner do, with CSRF validation on; `yii2-extensions/psr-bridge` and
  `httpsoft/http-message` are development requirements for it.

## What is covered

| Tests                                                      | Cover                                                                                                                                             |
| ---------------------------------------------------------- | ------------------------------------------------------------------------------------------------------------------------------------------------- |
| `BootstrapTest`                                            | The glue class: parameters, alias, client scripts and bundles, and that configured settings are kept.                                             |
| `FrontendFragmentTest`                                     | `config/bootstrap/frontend.php` of the layer, alone and appended to the `bootstrap` list by the starter's `config/web.php`.                       |
| `SiteControllerTest`, `ContactFormTest`                    | Home, about, contact and error views; the alerts for success and validation messages.                                                             |
| `UserLoginTest`, `AccountPagesTest`                        | Login, the users grid, the navigation for a guest and an administrator, signup, password reset and email verification views.                      |
| `AccountRoutesTest`                                        | The menu with the account routes another layer declares, and the logout label of an identity without a user name.                                 |
| `HealthActionTest`, `QuoteActionTest`, `ParamsTest`        | The two demonstration actions and the parameter reader.                                                                                           |
| `CodeExcerptTest`, `LiveRequestTest`                       | The two demonstration widgets: highlighted PHP and JSON excerpts and their configuration errors, and the route, action and timing of the request. |
| `InertiaBootstrapTest`, `ReactRefreshPreambleProviderTest` | The Inertia glue class: components, shared props, asset version, `public/hot` switch, and the React Refresh preamble.                             |
| `InertiaFragmentTest`                                      | The three configuration fragments of the Inertia layers, alone and through the starter's `config/web.php`.                                        |
| `InertiaReactPagesTest`, `InertiaVuePagesTest`             | Every view of the view contract as an Inertia page and as a full page, errors, forms, flash messages and the hot file.                            |
| `InertiaViewRendererTest`                                  | The view map against the views of the starter and the page components of both clients, and the rejected parameters.                               |
| `InertiaWorkerTest`                                        | Sequential requests in one worker: no shared prop, user, flash message or token reaches the next one; CSRF; asset version.                        |
| `ScaffoldManifestTest`                                     | The three layers as the engine expands them: shared files in both Inertia layers and none in `bootstrap`, contributions.                          |

Mutation testing covers `lib/`, the code that stays in `vendor/`. The classes under `layers/bootstrap/src/` and
`layers/inertia/src/` are copied into the project and covered by the functional tests above, without a mutation gate.
