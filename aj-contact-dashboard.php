<?php
/**
 * Plugin Name: AJ Contact Dashboard
 * Description: Custom contact form with admin dashboard to manage submissions.
 * Version: 1.0
 * Author: Aj
 */

if (!defined('ABSPATH')) exit;

// Create table on activation
register_activation_hook(__FILE__, 'ajcd_create_table');

function ajcd_create_table() {
    global $wpdb;

    $table_name = $wpdb->prefix . 'ajcd_messages';
    $charset_collate = $wpdb->get_charset_collate();

    $sql = "CREATE TABLE $table_name (
        id mediumint(9) NOT NULL AUTO_INCREMENT,
        name varchar(100) NOT NULL,
        email varchar(100) NOT NULL,
        message text NOT NULL,
        created_at datetime DEFAULT CURRENT_TIMESTAMP,
        PRIMARY KEY (id)
    ) $charset_collate;";

    require_once(ABSPATH . 'wp-admin/includes/upgrade.php');
    dbDelta($sql);
}
// Shortcode to display contact form
add_shortcode('aj_contact_form', 'ajcd_render_form');

function ajcd_render_form() {
    ob_start();
    ?>

    <form method="post">
        <p>
            <label>Name</label><br>
            <input type="text" name="ajcd_name" required>
        </p>

        <p>
            <label>Email</label><br>
            <input type="email" name="ajcd_email" required>
        </p>

        <p>
            <label>Message</label><br>
            <textarea name="ajcd_message" required></textarea>
        </p>

        <p>
            <input type="submit" name="ajcd_submit" value="Send">
        </p>

    </form>

    <?php
    return ob_get_clean();
}
add_action('init', 'ajcd_handle_form');

function ajcd_handle_form() {
    if (isset($_POST['ajcd_submit'])) {

        global $wpdb;
        $table = $wpdb->prefix . 'ajcd_messages';

        $name = sanitize_text_field($_POST['ajcd_name']);
        $email = sanitize_email($_POST['ajcd_email']);
        $message = sanitize_textarea_field($_POST['ajcd_message']);

        $wpdb->insert($table, [
            'name' => $name,
            'email' => $email,
            'message' => $message
        ]);
    }
}

// Add admin menu page
add_action('admin_menu', 'ajcd_register_admin_page');

function ajcd_register_admin_page() {
    add_menu_page(
        'AJ Contact Messages',
        'AJ Contacts',
        'manage_options',
        'aj-contact-dashboard',
        'ajcd_render_admin_page',
        'dashicons-email',
        26
    );
}

function ajcd_render_admin_page() {
    global $wpdb;
    $table = $wpdb->prefix . 'ajcd_messages';

    $results = $wpdb->get_results("SELECT * FROM $table ORDER BY created_at DESC");

    echo '<div class="wrap"><h1>Contact Messages</h1>';

    if (!$results) {
        echo '<p>No submissions yet.</p>';
    } else {
        echo '<table class="widefat fixed striped">';
        echo '<thead><tr>
                <th>ID</th>
                <th>Name</th>
                <th>Email</th>
                <th>Message</th>
                <th>Date</th>
              </tr></thead><tbody>';

        foreach ($results as $row) {
            echo '<tr>';
            echo '<td>' . esc_html($row->id) . '</td>';
            echo '<td>' . esc_html($row->name) . '</td>';
            echo '<td>' . esc_html($row->email) . '</td>';
            echo '<td>' . esc_html($row->message) . '</td>';
            echo '<td>' . esc_html($row->created_at) . '</td>';
            echo '</tr>';
        }

        echo '</tbody></table>';
    }

    echo '</div>';
}
