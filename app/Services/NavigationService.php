<?php

namespace App\Services;

use App\Enums\NavPage;
use App\Models\User;

/**
 * Which pages a person may open, so the sidebar never shows a page
 * the person is not allowed to open.
 */
class NavigationService
{
    /**
     * The pages the user may open, in sidebar order.
     *
     * @return list<NavPage>
     */
    public function pagesFor(User $user): array
    {
        return array_values(array_filter(
            NavPage::cases(),
            fn (NavPage $page): bool => $this->mayOpen($user, $page),
        ));
    }

    /**
     * The sidebar's pages as page props.
     *
     * @return list<array{key: string, title: string, url: string, section: string, group: ?string, group_title: ?string, tab: string}>
     */
    public function sidebarFor(User $user): array
    {
        $items = [];

        foreach ($this->pagesFor($user) as $page) {
            $items[] = [
                'key' => $page->value,
                'title' => $page->title(),
                'url' => route($page->routeName(), absolute: false),
                'section' => $page->section()->value,
                'group' => $page->group()?->value,
                'group_title' => $page->group()?->label(),
                'tab' => $page->tabLabel(),
            ];
        }

        return $items;
    }

    private function mayOpen(User $user, NavPage $page): bool
    {
        $permission = $page->permission();

        return $permission === null || $user->can($permission->value);
    }
}
