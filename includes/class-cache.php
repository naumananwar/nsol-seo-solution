<?php
defined('ABSPATH') || exit;

class NSOL_SEO_Cache
{
    public static function get($key)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_CACHE);
        $row = $wpdb->get_row($wpdb->prepare(
            "SELECT * FROM $table WHERE cache_key = %s AND (expires_at IS NULL OR expires_at > %s)",
            $key,
            current_time('mysql')
        ));
        if ($row) {
            return json_decode($row->data, true);
        }
        return false;
    }

    public static function set($key, $data, $ttl_hours = 24)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_CACHE);
        $expires = $ttl_hours ? date('Y-m-d H:i:s', current_time('timestamp') + ($ttl_hours * HOUR_IN_SECONDS)) : null;

        $wpdb->replace($table, [
            'cache_key'  => $key,
            'data'       => wp_json_encode($data),
            'expires_at' => $expires,
            'created_at' => current_time('mysql'),
        ]);
    }

    public static function delete($key)
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_CACHE);
        return $wpdb->delete($table, ['cache_key' => $key]);
    }

    public static function cleanup()
    {
        global $wpdb;
        $table = NSOL_SEO_Database::get_table(NSOL_SEO_TABLE_CACHE);
        $wpdb->query("DELETE FROM $table WHERE expires_at IS NOT NULL AND expires_at < '" . current_time('mysql') . "'");
    }

    public static function get_or_set($key, $callback, $ttl_hours = 24)
    {
        $cached = self::get($key);
        if ($cached !== false) {
            return $cached;
        }
        $data = $callback();
        if ($data !== null) {
            self::set($key, $data, $ttl_hours);
        }
        return $data;
    }
}
