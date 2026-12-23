# Inertia layers

The `inertia-react` and `inertia-vue` layers turn the pages of an application built from
[`yii2-framework/starter`][starter] into [Inertia][inertia] pages: the actions of the starter stay as they are, and each
view they render becomes a page component of a client built with [Vite][vite]. `inertia-react` draws the pages with
React 19, Tailwind CSS 4 and shadcn/ui; `inertia-vue` with Vue 3, Tailwind CSS 4 and Flowbite. A project takes one of
them, or the `bootstrap` layer, never two.

## Requirements

- What the [installation guide](installation.md#requirements) lists for every layer.
- `npm` on the path, and Node.js `^20.19.0` or `>=22.12.0`, the versions Vite 8 supports: [`php-forge/foxy`][foxy]
  installs the npm packages, and `composer update` builds the client.

## Add a layer

```bash
composer require yii2-framework/starter-frontend:^0.1
vendor/bin/scaffold add yii2-framework/starter-frontend --layer=inertia-react --yes    # or --layer=inertia-vue
composer update
php yii migrate
```

`add` writes into `composer.json` the requirements of the layer (`php-forge/foxy`, `php-forge/vite`,
`yii2-extensions/inertia`), the Foxy permission, `config.foxy.manager` set to `npm`, and `npm run build --if-present` in
`scripts.post-install-cmd` and `scripts.post-update-cmd`. A value the project already has keeps it. Then it writes the
files:

| Destination                                        | Mode      | Note                                                                                       |
| -------------------------------------------------- | --------- | ------------------------------------------------------------------------------------------ |
| `resources/js/**`, `resources/css/app.css`         | `replace` | The client: entry point, layout, components and one page component per view.               |
| `resources/views/app.php`                          | `replace` | Root view: the HTML document of a full page visit.                                         |
| `src/usecases/shared/view/InertiaViewRenderer.php` | `replace` | Renders each view of the starter as an Inertia page.                                       |
| `config/bootstrap/frontend.php`                    | `replace` | Registers the glue class; see [What needs no configuration](#what-needs-no-configuration). |
| `config/container/frontend.php`                    | `replace` | Binds `ViewRendererInterface` to `InertiaViewRenderer`.                                    |
| `config/modules/debug-frontend.php`                | `replace` | Adds the Inertia and Vite panels to the debugger in the `dev` environment.                 |
| `public/favicon.svg`, `public/favicon.ico`         | `replace` | Updated until you replace them.                                                            |
| `public/og.png`                                    | `replace` | Image of the link previews the root view declares.                                         |
| `vite.config.js`                                   | `replace` | Build of `resources/js` into `public/build`, and the development server.                   |
| `package.json`                                     | `append`  | Scripts `build` and `dev`, the npm packages of the client; your entries stay.              |
| `.gitignore`                                       | `append`  | Adds `foxy.lock`, `node_modules`, `/public/build` and `/public/hot`; your lines stay.      |

`composer update` installs the packages; Foxy then runs `npm install`, and the `post-update-cmd` script builds the
client into `public/build`, so the application renders right after it. `composer install` builds it the same way through
`post-install-cmd`, so a fresh clone, where `public/build` is ignored by Git, needs no extra step. The views of the
starter under `resources/views/` stay in the project and are not read: every page comes from the client.

Both scripts need `npm` on the machine that runs Composer, and the tools of the build (Vite, its plugins and Tailwind
CSS) are ordinary `dependencies` in `package.json`, so `npm install` also brings them when `NODE_ENV` is `production`.
Where the machine has no `npm`, for example a deployment that receives a build made elsewhere, run
`FOXY__RUN_ASSET_MANAGER=false composer install --no-scripts`: `--no-scripts` skips the build, and the variable keeps
Foxy, which runs as a Composer plugin whatever the scripts do, from looking for `npm`.

## Build and development server

```bash
npm run build    # writes public/build; PHP loads the client from there
npm run dev      # starts Vite on http://localhost:5173 with hot reload
```

While `npm run dev` runs, Vite writes the address of its server to `public/hot` and removes the file when it stops with
`Ctrl+C` or a termination signal. PHP loads the client from the development server while `public/hot` exists, and from
`public/build` otherwise, in every environment. A development server that was killed leaves the file behind: delete
`public/hot` to serve the build again.

Both files are read on every request, so a worker runtime that keeps the application in memory switches between the two
without a restart. The asset version of the pages follows them too: it changes with every build and when the development
server starts or stops, so an open page loads again with the assets that are served now.

The address is `http://localhost:5173` in `vite.config.js`, both as `devServerUrl` and as `server.port`; change both
together. The browser loads the client from that address directly, so with a runtime layer that runs PHP in Docker, run
`npm run dev` on the host.

## What needs no configuration

`config/bootstrap/frontend.php` returns the glue class of this package,
`yii2\framework\starter\frontend\inertia\Bootstrap`, with the entry point of the layer and, for React, the React Refresh
preamble the development server needs. `config/web.php` of the starter appends it to the `bootstrap` list, so Yii runs
it on every web request, also in a worker. It registers:

- the `inertia` component (`yii\inertia\Manager`) with `resources/views/app.php` as the root view, the asset version and
  the shared props below;
- the response handling of `yii2-extensions/inertia`, which answers redirects in the form an Inertia visit expects;
- the `vite` component (`PHPForge\Vite\Vite`), which the root view asks for the script and stylesheet tags.

A component the application configures itself is left as it is.

| Shared prop      | Value                                                                                                     |
| ---------------- | --------------------------------------------------------------------------------------------------------- |
| `accountRoutes`  | The `index`, `login`, `logout` and `signup` routes, as `Navigation::accountRoutes()` returns them.        |
| `appName`        | `Yii::$app->name`.                                                                                        |
| `auth`           | `isGuest`, and `user` with the `id`, `username` and `email` of the signed-in identity, never the record.  |
| `canAccessDebug` | Whether the `allowedIPs` and `allowedHosts` of the debugger accept the visitor.                           |
| `csrfToken`      | The CSRF token of the request; see [CSRF](#csrf).                                                         |
| `navigation`     | The entries of the main navigation, as `Navigation::items()` of the starter returns them for the visitor. |

Flash messages arrive in the top-level `flash` field of the page, not in its props, and validation errors in
`props.errors`; the actions of the starter already set both.

The navigation and the home page link to the routes of `accountRoutes` with plain anchors, and the sign-out button is a
plain form with the CSRF token, not an Inertia visit. A layer can therefore replace the account pages with HTML pages of
another module: an Inertia visit would show such a page in the error dialog of the client.

## Pages

`InertiaViewRenderer` maps every view of the [view contract][contract] of the starter to a page component under
`resources/js/Pages`, and turns its parameters into props: the users, pagination, sort order and filters of
`user/index`, the token of `user/reset-password` and `user/verify-email`, and the status, name and message of
`site/error`. The home page keeps the infinite scroll demonstration of Inertia, whose props the renderer produces. To
add a page, add an entry to `InertiaViewRenderer::COMPONENTS` and a component with that name.

`site/error` answers an Inertia visit with the `Site/Error` component and the status of the error, a full page visit
with the same component in the root view, and an `AJAX` request that is not an Inertia visit with the plain-text summary
the default renderer of the starter gives.

The forms post nested objects, for example `{"LoginForm": {"username": "..."}}`, which `Model::load()` reads with the
form name of the starter's models.

## CSRF

The request class of Yii stays as it is: the `yii\inertia\web\Request` class the Inertia library offers fails under the
worker runtimes of `yii2-extensions/psr-bridge`. Instead the client sends the token in the `X-CSRF-Token` header Yii
reads. It takes the token from the `csrf-token` meta tag of the first page, and from the `csrfToken` shared prop of
every page after it, because Yii issues a new token when the visitor signs in and the meta tag is not loaded again.
The sign-out form sends the same token in the field that the `csrf-param` meta tag names.

## Debugger

`config/modules/debug-frontend.php` registers the Inertia and Vite collectors and panels of `yii2-extensions/debug` with
string keys, and hands each collector to the component that emits its events. `config/web.php` of the starter merges it
into the `debug` module and drops the module outside the `dev` environment. The file sets no `allowedIPs`: the runtime
layer that serves the application decides which addresses reach the debugger.

## Switching layers and removing a layer

```bash
vendor/bin/scaffold remove yii2-framework/starter-frontend --yes
vendor/bin/scaffold prune --force
```

`remove` and `prune` take the files of the layer out as they do for the
[`bootstrap` layer](installation.md#removing-the-layer). `remove` also takes back what `add` wrote into `composer.json`
and the project left unchanged: the build script in `scripts.post-install-cmd` and `scripts.post-update-cmd`, the
requirements `php-forge/foxy`, `php-forge/vite` and `yii2-extensions/inertia`, the Foxy permission and
`config.foxy.manager`, unless another provider of the project contributes the same value. Its last line names the
`composer update` to run so that Composer uninstalls the packages nothing else requires. Then add another layer, or
`composer remove` the package.

Review by hand what stays:

- a value of `composer.json` you changed after the `add`, which `remove` names; an entry of a script list you edited in
  place stays without a notice;
- the `build` and `dev` scripts, `"type": "module"` and the npm packages of the client in `package.json`, which Foxy
  also changes;
- everything the layer wrote, when it was added with `php-forge/scaffold` `0.5`: that version kept no record, so
  `remove` names each value and leaves it. Take `npm run build --if-present` out of the two script lists before the next
  Composer run, or the build fails once `prune` has deleted `vite.config.js`.

[contract]: https://github.com/yii2-framework/starter/blob/main/docs/frontend-overlays.md#view-contract
[foxy]: https://github.com/php-forge/foxy
[inertia]: https://inertiajs.com
[starter]: https://github.com/yii2-framework/starter
[vite]: https://vite.dev
