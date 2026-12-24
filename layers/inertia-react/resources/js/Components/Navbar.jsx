import { Link, usePage } from "@inertiajs/react";
import { useEffect, useState } from "react";

import { csrfParam } from "../csrf";
import { useTheme } from "../hooks/useTheme";
import ThemeToggle from "./ThemeToggle";

const landingLinks = [
    { href: "/#new-in-22", label: "What’s new" },
    { href: "/#stack", label: "Stack" },
    { href: "/#demo", label: "Explore" },
];

/**
 * Renders a navigation entry. The account pages may be plain HTML pages of another module, which an Inertia visit shows
 * in its error dialog, so their entries load the page in full.
 */
function NavigationLink({ account, ...props }) {
    return account ? <a {...props} /> : <Link prefetch {...props} />;
}

/**
 * Renders the sign-out button as a plain form, so the browser follows the answer to a page of any kind.
 */
function SignOutForm({ action, token, className }) {
    return (
        <form action={action} method="post" className="contents">
            <input type="hidden" name={csrfParam()} value={token ?? ""} />
            <button type="submit" className={className}>
                Sign out
            </button>
        </form>
    );
}

/**
 * Renders the main navigation: the sections of the home page, and the entries that `Navigation::items()` of the starter
 * gives the visitor in the `navigation` shared prop; `accountRoutes` tells which of them are account pages. A route no
 * extension declares is `null`, and has no entry and no sign-out button.
 */
export default function Navbar() {
    const { props, url } = usePage();
    const [open, setOpen] = useState(false);
    const { theme, toggleTheme } = useTheme();

    const { accountRoutes } = props;
    const accountPaths = Object.values(accountRoutes);
    const canSignOut = !props.auth.isGuest && accountRoutes.logout !== null;

    const isActive = (href) =>
        url === href ||
        url.startsWith(`${href}?`) ||
        url.startsWith(`${href}/`);

    const closeMenu = () => setOpen(false);

    useEffect(() => {
        if (!open) {
            return undefined;
        }

        const handleKeyDown = (event) => {
            if (event.key === "Escape") {
                setOpen(false);
            }
        };

        document.addEventListener("keydown", handleKeyDown);

        return () => {
            document.removeEventListener("keydown", handleKeyDown);
        };
    }, [open]);

    return (
        <header className="site-header">
            <nav className="site-nav" aria-label="Primary navigation">
                <div className="site-nav__inner">
                    <Link
                        href="/"
                        className="site-brand"
                        aria-label="Yii Framework 22.0 preview home"
                        onClick={closeMenu}
                    >
                        <img
                            src="/images/yii_logo_light.svg"
                            alt=""
                            className="site-brand__logo dark:hidden"
                        />
                        <img
                            src="/images/yii_logo_dark.svg"
                            alt=""
                            className="site-brand__logo hidden dark:block"
                        />
                        <span>22.0 preview</span>
                    </Link>

                    <div className="site-nav__desktop">
                        {landingLinks.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                className="site-nav__link"
                            >
                                {item.label}
                            </Link>
                        ))}
                        <a
                            href="https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md"
                            className="site-nav__link"
                            rel="noopener noreferrer"
                            target="_blank"
                        >
                            Upgrade guide
                        </a>

                        <ThemeToggle theme={theme} onToggle={toggleTheme} />

                        {props.navigation.map((item) => (
                            <NavigationLink
                                key={item.route}
                                href={item.route}
                                account={accountPaths.includes(item.route)}
                                aria-current={
                                    isActive(item.route) ? "page" : undefined
                                }
                                className={
                                    item.route === accountRoutes.signup
                                        ? "site-nav__primary"
                                        : "site-nav__account"
                                }
                            >
                                {item.label}
                            </NavigationLink>
                        ))}
                        {props.auth.user?.username && (
                            <span className="site-nav__link">
                                {props.auth.user.username}
                            </span>
                        )}
                        {canSignOut && (
                            <SignOutForm
                                action={accountRoutes.logout}
                                token={props.csrfToken}
                                className="site-nav__primary"
                            />
                        )}
                    </div>

                    <div className="site-nav__mobile-actions">
                        <ThemeToggle theme={theme} onToggle={toggleTheme} />
                        <button
                            type="button"
                            className="site-nav__menu-button"
                            aria-expanded={open}
                            aria-controls={
                                open ? "mobile-navigation" : undefined
                            }
                            aria-label={
                                open ? "Close navigation" : "Open navigation"
                            }
                            onClick={() => setOpen((value) => !value)}
                        >
                            <span
                                className={`site-nav__menu-icon${
                                    open ? " site-nav__menu-icon--open" : ""
                                }`}
                                aria-hidden="true"
                            >
                                <span />
                                <span />
                                <span />
                            </span>
                        </button>
                    </div>
                </div>

                {open && (
                    <div id="mobile-navigation" className="site-nav__mobile">
                        {landingLinks.map((item) => (
                            <Link
                                key={item.href}
                                href={item.href}
                                onClick={closeMenu}
                            >
                                {item.label}
                            </Link>
                        ))}
                        <a
                            href="https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md"
                            rel="noopener noreferrer"
                            target="_blank"
                            onClick={closeMenu}
                        >
                            Upgrade guide
                        </a>
                        {props.navigation.map((item) => (
                            <NavigationLink
                                key={item.route}
                                href={item.route}
                                account={accountPaths.includes(item.route)}
                                aria-current={
                                    isActive(item.route) ? "page" : undefined
                                }
                                className={
                                    item.route === accountRoutes.signup
                                        ? "site-nav__mobile-primary"
                                        : undefined
                                }
                                onClick={closeMenu}
                            >
                                {item.label}
                            </NavigationLink>
                        ))}
                        {canSignOut && (
                            <SignOutForm
                                action={accountRoutes.logout}
                                token={props.csrfToken}
                                className="site-nav__mobile-logout"
                            />
                        )}
                    </div>
                )}
            </nav>
        </header>
    );
}
