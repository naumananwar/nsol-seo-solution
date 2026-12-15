<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Roles
{
    public static function add_roles()
    {
        add_role('seo_viewer', __('SEO Viewer', 'nsol-seo'), [
            'read'              => true,
            'nsol_seo_view'     => true,
        ]);

        $editor = get_role('editor');
        if ($editor) {
            $editor->add_cap('nsol_seo_view');
            $editor->add_cap('nsol_seo_edit');
            $editor->add_cap('nsol_seo_apply_fixes');
        }

        $admin = get_role('administrator');
        if ($admin) {
            $admin->add_cap('nsol_seo_view');
            $admin->add_cap('nsol_seo_edit');
            $admin->add_cap('nsol_seo_apply_fixes');
            $admin->add_cap('nsol_seo_manage_settings');
            $admin->add_cap('nsol_seo_export');
            $admin->add_cap('nsol_seo_delete');
        }
    }

    public static function remove_roles()
    {
        remove_role('seo_viewer');

        $editor = get_role('editor');
        if ($editor) {
            $editor->remove_cap('nsol_seo_view');
            $editor->remove_cap('nsol_seo_edit');
            $editor->remove_cap('nsol_seo_apply_fixes');
        }

        $admin = get_role('administrator');
        if ($admin) {
            $admin->remove_cap('nsol_seo_view');
            $admin->remove_cap('nsol_seo_edit');
            $admin->remove_cap('nsol_seo_apply_fixes');
            $admin->remove_cap('nsol_seo_manage_settings');
            $admin->remove_cap('nsol_seo_export');
            $admin->remove_cap('nsol_seo_delete');
        }
    }

    public static function can_view()
    {
        return current_user_can('nsol_seo_view') || current_user_can('manage_options');
    }

    public static function can_edit()
    {
        return current_user_can('nsol_seo_edit') || current_user_can('manage_options');
    }

    public static function can_apply_fixes()
    {
        return current_user_can('nsol_seo_apply_fixes') || current_user_can('manage_options');
    }

    public static function can_manage_settings()
    {
        return current_user_can('nsol_seo_manage_settings') || current_user_can('manage_options');
    }

    public static function can_export()
    {
        return current_user_can('nsol_seo_export') || current_user_can('manage_options');
    }

    public static function can_delete()
    {
        return current_user_can('nsol_seo_delete') || current_user_can('manage_options');
    }
}
