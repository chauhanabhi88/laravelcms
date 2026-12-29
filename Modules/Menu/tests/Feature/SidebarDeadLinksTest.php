<?php

use Modules\Menu\Models\Menu;
use Modules\Menu\Repositories\MenuRepository;
use Tests\TestCase;

uses(TestCase::class);

beforeEach(function () {
    migrateModules('Modules/Language/database/migrations');
    actingAsModuleAdmin(['admin.menu.index', 'admin.user.index', 'admin.shop_order.index', 'admin.shop_item.index']);
});

function sidebarRow(string $label, ?string $link = null, int $parent = 0): Menu
{
    return Menu::create(['label' => $label, 'link' => $link, 'parent_id' => $parent, 'link_target' => 2, 'sort_order' => 1, 'is_system' => 1, 'status' => 1]);
}

it('leaves out rows whose route does not exist and still renders the page', function () {
    $live = sidebarRow('Live heading');
    sidebarRow('Users', 'admin.user.index', $live->id);
    sidebarRow('Dead child', 'admin.shop_item.index', $live->id);
    $dead = sidebarRow('Dead heading');
    sidebarRow('Orders', 'admin.shop_order.index', $dead->id);
    sidebarRow('Dead top link', 'admin.shop_order.index');
    sidebarRow('Outside', 'https://example.com/help');

    $menu = app(MenuRepository::class)->getMenu();

    expect($menu)->toContain('Live heading', route('admin.user.index'), 'https://example.com/help')
        ->not->toContain('Dead child')
        ->not->toContain('Dead heading')
        ->not->toContain('Orders')
        ->not->toContain('Dead top link');

    $this->get(route('admin.menu.index'))->assertOk()->assertSee('Live heading');
});

it('still hides links the admin has no permission for', function () {
    $heading = sidebarRow('People');
    sidebarRow('Users', 'admin.user.index', $heading->id);
    sidebarRow('Roles', 'admin.role.index', $heading->id);

    expect(app(MenuRepository::class)->getMenu())->toContain('Users')->not->toContain('Roles');
});
