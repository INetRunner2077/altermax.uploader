<?php

namespace Altermax\Uploader\Admin;

class Menu
{
    public static function doOnBuildGlobalMenu(&$aGlobalMenu, &$aModuleMenu)
    {
        global $USER;

        if($USER->IsAdmin())
        {
            $aGlobalMenu['global_menu_altermax_uploader'] = [
                'menu_id' => 'alter_up',
                'text' => 'Altermax Импорт Exel, CSV, TXT',
                'title' => 'AltermaxShop',
                'sort' => '70',
                'items_id' => 'global_menu_altermax_uploader',
                'help_section' => 'settings',
                'items' => [

                ]
                //'url' => '',
            ];

            $aModuleMenu[] = [
                'parent_menu' => 'global_menu_altermax_uploader',
                'sort' => '100',
                'text' => 'Настройки',
                'title' => 'Настройки',
                'more_url' => [
                ],
                'icon' => 'sender_menu_icon',
                'page_icon' => 'sender_menu_icon',
                'items_id' => 'am_uploader_profile',
                'items' => [
                    [
                        'text' => 'Профили',
                        'title' => 'Профили',
                        'url' => 'am_uploader_profile.php',
                    ],
                    [
                        'text' => 'Импорт Exel, CSV, TXT',
                        'title' => 'Импорт Exel, CSV, TXT',
                        'url' => 'am_uploader.php',
                    ],
                ]
            ];

        }
    }
}
