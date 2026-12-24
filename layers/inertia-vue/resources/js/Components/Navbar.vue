<script setup>
import { computed, ref } from "vue";
import { Link, usePage } from "@inertiajs/vue3";
import { csrfParam } from "../csrf.js";
import { useTheme } from "../composables/useTheme.js";
import ThemeToggle from "./ThemeToggle.vue";

const page = usePage();
const open = ref(false);
const { theme, toggleTheme } = useTheme();

// the server decides which entries the visitor gets in the `navigation` shared prop, from `Navigation::items()` of the
// starter, and which routes are the account pages in `accountRoutes`; a route no extension declares is `null`.
const accountRoutes = computed(() => page.props.accountRoutes);
const canSignOut = computed(
    () => !page.props.auth.isGuest && accountRoutes.value.logout !== null,
);

// the account pages may be plain HTML pages of another module, which an Inertia visit shows in its error dialog, so
// their entries load the page in full.
const isAccount = (route) => Object.values(accountRoutes.value).includes(route);

const landingLinks = [
    { href: "/#new-in-22", label: "What’s new" },
    { href: "/#stack", label: "Stack" },
    { href: "/#demo", label: "Explore" },
];

const isActive = (href) => {
    const current = page.url;

    return (
        current === href ||
        current.startsWith(href + "?") ||
        current.startsWith(href + "/")
    );
};

const closeMenu = () => {
    open.value = false;
};
</script>

<template>
    <header class="site-header">
        <nav
            class="site-nav"
            aria-label="Primary navigation"
            @keydown.esc="closeMenu"
        >
            <div class="site-nav__inner">
                <Link
                    href="/"
                    class="site-brand"
                    aria-label="Yii Framework 22.0 preview home"
                    @click="closeMenu"
                >
                    <img
                        src="/images/yii_logo_light.svg"
                        alt=""
                        class="site-brand__logo dark:hidden"
                    />
                    <img
                        src="/images/yii_logo_dark.svg"
                        alt=""
                        class="site-brand__logo hidden dark:block"
                    />
                    <span>22.0 preview</span>
                </Link>

                <div class="site-nav__desktop">
                    <Link
                        v-for="item in landingLinks"
                        :key="item.href"
                        :href="item.href"
                        class="site-nav__link"
                    >
                        {{ item.label }}
                    </Link>
                    <a
                        href="https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md"
                        class="site-nav__link"
                        rel="noopener noreferrer"
                        target="_blank"
                    >
                        Upgrade guide
                    </a>

                    <ThemeToggle :theme="theme" @toggle="toggleTheme" />

                    <component
                        :is="isAccount(item.route) ? 'a' : Link"
                        v-for="item in page.props.navigation"
                        :key="item.route"
                        :href="item.route"
                        :prefetch="!isAccount(item.route) || undefined"
                        :aria-current="
                            isActive(item.route) ? 'page' : undefined
                        "
                        :class="
                            item.route === accountRoutes.signup
                                ? 'site-nav__primary'
                                : 'site-nav__account'
                        "
                    >
                        {{ item.label }}
                    </component>
                    <span
                        v-if="page.props.auth.user?.username"
                        class="site-nav__link"
                    >
                        {{ page.props.auth.user.username }}
                    </span>
                    <form
                        v-if="canSignOut"
                        :action="accountRoutes.logout"
                        method="post"
                        class="contents"
                    >
                        <input
                            type="hidden"
                            :name="csrfParam()"
                            :value="page.props.csrfToken"
                        />
                        <button type="submit" class="site-nav__primary">
                            Sign out
                        </button>
                    </form>
                </div>

                <div class="site-nav__mobile-actions">
                    <ThemeToggle :theme="theme" @toggle="toggleTheme" />
                    <button
                        type="button"
                        class="site-nav__menu-button"
                        :aria-expanded="open"
                        aria-controls="mobile-navigation"
                        :aria-label="
                            open ? 'Close navigation' : 'Open navigation'
                        "
                        @click="open = !open"
                    >
                        <span
                            class="site-nav__menu-icon"
                            :class="{ 'site-nav__menu-icon--open': open }"
                            aria-hidden="true"
                        >
                            <span></span>
                            <span></span>
                            <span></span>
                        </span>
                    </button>
                </div>
            </div>

            <div v-show="open" id="mobile-navigation" class="site-nav__mobile">
                <Link
                    v-for="item in landingLinks"
                    :key="item.href"
                    :href="item.href"
                    @click="closeMenu"
                >
                    {{ item.label }}
                </Link>
                <a
                    href="https://github.com/yiisoft/yii2/blob/22.0/framework/UPGRADE-22.md"
                    rel="noopener noreferrer"
                    target="_blank"
                    @click="closeMenu"
                >
                    Upgrade guide
                </a>
                <component
                    :is="isAccount(item.route) ? 'a' : Link"
                    v-for="item in page.props.navigation"
                    :key="item.route"
                    :href="item.route"
                    :prefetch="!isAccount(item.route) || undefined"
                    :aria-current="isActive(item.route) ? 'page' : undefined"
                    :class="
                        item.route === accountRoutes.signup
                            ? 'site-nav__mobile-primary'
                            : undefined
                    "
                    @click="closeMenu"
                >
                    {{ item.label }}
                </component>
                <form
                    v-if="canSignOut"
                    :action="accountRoutes.logout"
                    method="post"
                    class="contents"
                >
                    <input
                        type="hidden"
                        :name="csrfParam()"
                        :value="page.props.csrfToken"
                    />
                    <button type="submit" class="site-nav__mobile-logout">
                        Sign out
                    </button>
                </form>
            </div>
        </nav>
    </header>
</template>
