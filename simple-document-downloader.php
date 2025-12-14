<?php
/**
 * Plugin Name: Simple Document Downloader
 * Plugin URI: https://example.com/simple-document-downloader
 * Description: Simple document and image manager WordPress plugin. Supports: PDF, DOC, DOCX, images (JPG, PNG, GIF, WebP). Files stored outside WordPress folder.
 * Version: 2.1
 * Author: in-Spiration WebDev
 * Author URI: https://in-spiration.hu
 * License: GPL v2 or later
 * License URI: https://www.gnu.org/licenses/gpl-2.0.html
 * Text Domain: simple-document-downloader
 * 
 * Funkciók:
 * - Shortcode-ok: [list_documents], [display_document], [display_documents]
 * - Admin menü: Eszközök > Dokumentumok kezelése (4 tab)
 * - Fájltárolás WordPress telepítésen kívül
 * - Támogatott fájlok: PDF, DOC, DOCX, JPG, PNG, GIF, WebP
 * - Feltöltés, csere és törlés funkciók biztonsági ellenőrzésekkel
 * - Shortcode generátor tab (vizuális generálás és másolás)
 * - Modern Tailwind CSS admin felület
 * 
 * v2.1 Új funkciók:
 * - 🗑️ Fájl törlés (Nonce védelem, JavaScript confirm)
 * - 📝 Shortcode generátor (3 típus: egyedi/több/összes fájl)
 * - 📋 Vágólapra másolás 1 kattintással
 * - 🔧 Feltöltés bugfix (wp_handle_upload path ütközés)
 * 
 * Fájlstruktúra:
 * - simple-document-downloader.php - Fő plugin fájl (core functionality)
 * - includes/class-shortcodes.php - Shortcode-ok osztály (frontend display)
 */

// Közvetlen hozzáférés tiltása
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

// ===== Többnyelvűség betöltése =====
add_action('plugins_loaded', function() {
    load_plugin_textdomain('simple-document-downloader', false, dirname(plugin_basename(__FILE__)) . '/languages/');
});

// ===== Beállítások =====
// FONTOS: A mappa a WordPress telepítésen KÍVÜL van a jobb biztonság érdekében
// Például: ha a WP a /var/www/html/wordpress-ban van, akkor a dokumentumok /var/www/html/documents-ban
define('DOCS_ABS_PATH', dirname(ABSPATH) . '/documents');        // abszolút útvonal WordPress mappán kívül
define('DOCS_MAX_SIZE', 10 * 1024 * 1024);                       // max 10 MB fájlméret

// Engedélyezett fájltípusok és MIME típusok
define('DOCS_ALLOWED_MIMES', array(
    'pdf'  => 'application/pdf',
    'doc'  => 'application/msword',
    'docx' => 'application/vnd.openxmlformats-officedocument.wordprocessingml.document',
    'jpg'  => 'image/jpeg',
    'jpeg' => 'image/jpeg',
    'png'  => 'image/png',
    'gif'  => 'image/gif',
    'webp' => 'image/webp',
));

// Fájltípus ikonok emoji-ban
function get_file_icon($filename) {
    $ext = strtolower(pathinfo($filename, PATHINFO_EXTENSION));
    $icons = array(
        'pdf'  => '📕',
        'doc'  => '📘',
        'docx' => '📘',
        'jpg'  => '🖼️',
        'jpeg' => '🖼️',
        'png'  => '🖼️',
        'gif'  => '🖼️',
        'webp' => '🖼️',
    );
    return isset($icons[$ext]) ? $icons[$ext] : '📄';
}

// ===== Segéd: mappa létezzen + biztonsági védelem =====
add_action('init', function () {
    if ( ! is_dir(DOCS_ABS_PATH) ) {
        wp_mkdir_p(DOCS_ABS_PATH);
        
        // .htaccess létrehozása - közvetlen hozzáférés tiltása
        $htaccess_file = DOCS_ABS_PATH . '/.htaccess';
        if ( ! file_exists($htaccess_file) ) {
            $htaccess_content = "# Közvetlen hozzáférés tiltása\n";
            $htaccess_content .= "Deny from all\n";
            @file_put_contents($htaccess_file, $htaccess_content);
            @chmod($htaccess_file, 0644);
        }
        
        // index.php létrehozása - könyvtár listázás megakadályozása
        $index_file = DOCS_ABS_PATH . '/index.php';
        if ( ! file_exists($index_file) ) {
            @file_put_contents($index_file, "<?php\n// Silence is golden.\n");
            @chmod($index_file, 0644);
        }
    }
});

// ===== Letöltési handler =====
add_action('init', function () {
    if ( isset($_GET['docs_download']) && ! empty($_GET['docs_download']) ) {
        $file = basename(wp_unslash($_GET['docs_download']));
        $filepath = DOCS_ABS_PATH . '/' . $file;
        
        // Ellenőrzések
        if ( ! file_exists($filepath) || ! is_readable($filepath) ) {
            wp_die(__('File not found or not readable.', 'simple-document-downloader'));
        }
        
        // Fájl kiterjesztés ellenőrzése
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        
        if ( ! in_array($ext, $allowed_extensions) ) {
            wp_die(__('File type not allowed.', 'simple-document-downloader'));
        }
        
        // MIME típus meghatározása
        $mime_type = DOCS_ALLOWED_MIMES[$ext];
        
        // Disposition: inline képekhez és PDF-hez, attachment a többihez
        $disposition = in_array($ext, array('pdf', 'jpg', 'jpeg', 'png', 'gif', 'webp')) ? 'inline' : 'attachment';
        
        // Letöltés küldése
        header('Content-Type: ' . $mime_type);
        header('Content-Disposition: ' . $disposition . '; filename="' . sanitize_file_name($file) . '"');
        header('Content-Length: ' . filesize($filepath));
        header('Cache-Control: private, max-age=0, must-revalidate');
        header('Pragma: public');
        
        // Fájl kimenet és kilépés
        readfile($filepath);
        exit;
    }
});

// ===== Shortcode-ok betöltése =====
require_once plugin_dir_path( __FILE__ ) . 'includes/class-shortcodes.php';

// ===== Tailwind CSS betöltése az admin oldalon =====
add_action('admin_enqueue_scripts', function ($hook) {
    // Csak a saját admin oldalunkon töltjük be
    if ($hook !== 'tools_page_manage_documents') {
        return;
    }
    
    // Tailwind CSS CDN
    wp_enqueue_script(
        'tailwind-cdn',
        'https://cdn.tailwindcss.com',
        array(),
        '3.3.0',
        false
    );
    
    // Tailwind konfiguráció és egyedi CSS
    add_action('admin_head', function() {
        echo '<script>
            tailwind.config = {
                theme: {
                    extend: {
                        colors: {
                            primary: "#2563eb",
                            secondary: "#64748b",
                        }
                    }
                }
            }
        </script>';
        
        // Egyedi CSS a settings_errors üzenetek szép megjelenítéséhez
        echo '<style>
            .wrap .notice {
                border: none !important;
                border-radius: 0.5rem !important;
                padding: 1rem !important;
                margin: 1rem 0 !important;
                box-shadow: 0 1px 3px 0 rgba(0, 0, 0, 0.1) !important;
            }
            .wrap .notice.notice-success,
            .wrap .notice.updated {
                background-color: #ecfdf5 !important;
                border-left: 4px solid #10b981 !important;
                color: #065f46 !important;
            }
            .wrap .notice.notice-error {
                background-color: #fef2f2 !important;
                border-left: 4px solid #ef4444 !important;
                color: #991b1b !important;
            }
            .wrap .notice.notice-warning {
                background-color: #fffbeb !important;
                border-left: 4px solid #f59e0b !important;
                color: #92400e !important;
            }
            .wrap .notice.notice-info {
                background-color: #eff6ff !important;
                border-left: 4px solid #3b82f6 !important;
                color: #1e40af !important;
            }
            .wrap .notice p {
                margin: 0 !important;
                font-weight: 500 !important;
            }
            .wrap .notice p:before {
                content: "✓ ";
                margin-right: 0.5rem;
            }
            .wrap .notice.notice-error p:before {
                content: "✗ ";
            }
            .wrap .notice.notice-warning p:before {
                content: "⚠ ";
            }
            .wrap .notice.notice-info p:before {
                content: "ℹ ";
            }
        </style>';
    });
});

// ===== Admin menü =====
add_action('admin_menu', function () {
    add_management_page( // Eszközök menü alá
        __('Document Management', 'simple-document-downloader'),
        __('Document Management', 'simple-document-downloader'),
        'upload_files',
        'manage_documents',
        'render_manage_documents_admin_page'
    );
});

// ===== Admin űrlap feldolgozás =====
add_action('admin_init', function () {
    // TÖRLÉS kezelése (GET paraméter)
    if ( isset($_GET['delete_file']) && !empty($_GET['delete_file']) ) {
        if ( ! current_user_can('upload_files') ) {
            add_settings_error('docs_manage', 'no_caps', __('You do not have permission to delete.', 'simple-document-downloader'), 'error');
            return;
        }
        
        // Nonce ellenőrzés
        if ( ! isset($_GET['_wpnonce']) || ! wp_verify_nonce($_GET['_wpnonce'], 'delete_file_' . $_GET['delete_file']) ) {
            wp_die(__('Security check failed.', 'simple-document-downloader'));
        }
        
        $file_to_delete = basename(wp_unslash($_GET['delete_file']));
        $file_path = DOCS_ABS_PATH . '/' . $file_to_delete;
        
        // Ellenőrzések
        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        $ext = strtolower(pathinfo($file_to_delete, PATHINFO_EXTENSION));
        
        if ( !in_array($ext, $allowed_extensions) ) {
            add_settings_error('docs_manage', 'bad_ext', __('File type not allowed.', 'simple-document-downloader'), 'error');
        } elseif ( !file_exists($file_path) ) {
            add_settings_error('docs_manage', 'not_found', __('File not found.', 'simple-document-downloader'), 'error');
        } else {
            // Törlés
            if ( @unlink($file_path) ) {
                add_settings_error('docs_manage', 'deleted', sprintf(__('File successfully deleted: %s', 'simple-document-downloader'), esc_html($file_to_delete)), 'updated');
            } else {
                add_settings_error('docs_manage', 'delete_fail', __('Failed to delete file.', 'simple-document-downloader'), 'error');
            }
        }
        
        // Redirect vissza a listához
        wp_safe_redirect( add_query_arg(array('page'=>'manage_documents', 'tab'=>'list'), admin_url('tools.php')) );
        exit;
    }
    
    // Feltöltés vagy csere kezelése
    if (
        isset($_POST['docs_action']) &&
        in_array($_POST['docs_action'], array('upload_new', 'replace_existing'))
    ) {
        if ( ! current_user_can('upload_files') ) {
            add_settings_error('docs_manage', 'no_caps', __('You do not have permission for this operation.', 'simple-document-downloader'), 'error');
            return;
        }

        check_admin_referer('docs_manage_nonce', 'docs_manage_nonce_field');

        $action = sanitize_text_field($_POST['docs_action']);
        
        // Fájl feltöltés ellenőrzése
        if (empty($_FILES['document_pdf']) || !isset($_FILES['document_pdf']['tmp_name'])) {
            add_settings_error('docs_manage', 'missing_upload', __('No file selected for upload.', 'simple-document-downloader'), 'error');
            return;
        }

        $file_arr = $_FILES['document_pdf'];
        
        // Feltöltési hiba ellenőrzése
        if ($file_arr['error'] !== UPLOAD_ERR_OK) {
            add_settings_error('docs_manage', 'upload_error', sprintf(__('Upload error occurred (code: %s).', 'simple-document-downloader'), $file_arr['error']), 'error');
            return;
        }
        
        // Fájlméret ellenőrzése
        if ($file_arr['size'] > DOCS_MAX_SIZE) {
            $max_mb = DOCS_MAX_SIZE / 1024 / 1024;
            add_settings_error('docs_manage', 'file_too_large', sprintf(__('File too large. Maximum %s MB allowed.', 'simple-document-downloader'), $max_mb), 'error');
            return;
        }

        // MIME és kiterjesztés ellenőrzés
        $check = wp_check_filetype_and_ext(
            $file_arr['tmp_name'],
            $file_arr['name'],
            DOCS_ALLOWED_MIMES
        );

        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        if ( empty($check['ext']) || !in_array(strtolower($check['ext']), $allowed_extensions) ) {
            $allowed_list = implode(', ', array_map('strtoupper', $allowed_extensions));
            add_settings_error('docs_manage', 'bad_type', sprintf(__('File type not allowed. Allowed: %s', 'simple-document-downloader'), $allowed_list), 'error');
            return;
        }

        // Fájlnév meghatározása
        if ($action === 'replace_existing') {
            $target_file = isset($_POST['target_file']) ? basename(wp_unslash($_POST['target_file'])) : '';
            $target_path = DOCS_ABS_PATH . '/' . $target_file;
            
            if (empty($target_file) || !file_exists($target_path)) {
                add_settings_error('docs_manage', 'missing_target', __('Selected target file does not exist.', 'simple-document-downloader'), 'error');
                return;
            }
        } else {
            // Új fájl feltöltése
            $target_file = sanitize_file_name($file_arr['name']);
            $target_path = DOCS_ABS_PATH . '/' . $target_file;
            
            // Ellenőrzés, hogy már létezik-e
            if (file_exists($target_path)) {
                add_settings_error('docs_manage', 'file_exists', __('A file with this name already exists. Use the \'Replace File\' function.', 'simple-document-downloader'), 'error');
                return;
            }
        }

        // WordPress upload handler használata
        $custom_upload_dir = function($dirs) {
            return array(
                'path'   => DOCS_ABS_PATH,
                'url'    => '',
                'subdir' => '',
                'basedir' => DOCS_ABS_PATH,
                'baseurl' => '',
                'error'  => false,
            );
        };
        add_filter('upload_dir', $custom_upload_dir);

        $upload = wp_handle_upload($file_arr, array(
            'test_form' => false,
            'mimes'     => DOCS_ALLOWED_MIMES,
        ));

        remove_filter('upload_dir', $custom_upload_dir);

        if ( isset($upload['error']) ) {
            add_settings_error('docs_manage', 'handle_err', sprintf(__('Upload error: %s', 'simple-document-downloader'), $upload['error']), 'error');
            return;
        }

        $temp_file = $upload['file'];
        
        // Biztonsági mentés ha csere
        if ($action === 'replace_existing' && file_exists($target_path)) {
            $backup_path = $target_path . '.bak';
            // Csak az utolsó .bak-ot tartjuk meg
            if (file_exists($backup_path)) {
                @unlink($backup_path);
            }
            @copy($target_path, $backup_path);
            @chmod($backup_path, 0600); // Csak olvasható a szerver által
        }

        // Fájl áthelyezése/mentése
        $success = false;
        
        // Ha temp_file és target_path UGYANAZ, akkor a fájl már jó helyen van!
        if ( realpath($temp_file) === realpath($target_path) ) {
            if (file_exists($temp_file)) {
                $success = true;
            }
        } elseif ( is_readable($temp_file) ) {
            // Fájl áthelyezése/cseréje
            if (file_exists($target_path)) {
                @unlink($target_path);
            }
            
            if ( @rename($temp_file, $target_path) ) {
                $success = true;
            } elseif ( @copy($temp_file, $target_path) ) {
                $success = true;
                @unlink($temp_file);
            }
        }

        if ($success) {
            // Biztonságos jogosultságok beállítása
            @chmod($target_path, 0644);
            
            $message = ($action === 'replace_existing') 
                ? sprintf(__('Successful replacement: %s', 'simple-document-downloader'), esc_html($target_file))
                : sprintf(__('Successful upload: %s', 'simple-document-downloader'), esc_html($target_file));
            add_settings_error('docs_manage', 'ok', $message, 'updated');
        } else {
            add_settings_error('docs_manage', 'copy_fail', __('Failed to perform file operation.', 'simple-document-downloader'), 'error');
        }

        // Visszairányítás
        wp_safe_redirect( add_query_arg(array('page'=>'manage_documents'), admin_url('tools.php')) );
        exit;
    }
});

// ===== Admin oldal kirajzolása =====
function render_manage_documents_admin_page() {
    if ( ! current_user_can('upload_files') ) {
        wp_die(__('You do not have permission to view.', 'simple-document-downloader'));
    }

    // Engedélyezett fájlok listázása
    $files = array();
    $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
    if ( is_dir(DOCS_ABS_PATH) ) {
        foreach ( scandir(DOCS_ABS_PATH) as $file ) {
            $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
            if ( in_array($ext, $allowed_extensions) && strpos($file, '.') !== 0 && !preg_match('/\.bak$/i', $file) ) {
                $files[] = $file;
            }
        }
    }

    $focus = isset($_GET['focus']) ? basename(wp_unslash($_GET['focus'])) : '';
    $max_mb = DOCS_MAX_SIZE / 1024 / 1024;
    $active_tab = isset($_GET['tab']) ? sanitize_text_field($_GET['tab']) : 'upload';
    
    ?>
    <div class="wrap">
        <div class="max-w-7xl mx-auto py-6">
            
            <!-- Header -->
            <div class="mb-8">
                <h1 class="text-3xl font-bold text-gray-900 flex items-center gap-3">
                    📁 <?php echo esc_html__('Document Management', 'simple-document-downloader'); ?>
                </h1>
                <p class="mt-2 text-sm text-gray-600">
                    <?php echo esc_html__('Document and image management outside WordPress folder', 'simple-document-downloader'); ?>
                </p>
            </div>

            <?php settings_errors('docs_manage'); ?>

            <!-- Info Card -->
            <div class="bg-blue-50 border-l-4 border-blue-500 p-4 mb-6 rounded-r-lg shadow-sm">
                <div class="flex">
                    <div class="flex-shrink-0">
                        <span class="text-2xl">ℹ️</span>
                    </div>
                    <div class="ml-3">
                        <h3 class="text-sm font-medium text-blue-800"><?php echo esc_html__('Important Information', 'simple-document-downloader'); ?></h3>
                        <div class="mt-2 text-sm text-blue-700 space-y-1">
                            <p>📄 <?php echo esc_html__('Supported: PDF, DOC, DOCX', 'simple-document-downloader'); ?></p>
                            <p>🖼️ <?php echo esc_html__('Images: JPG, PNG, GIF, WebP', 'simple-document-downloader'); ?></p>
                            <p>📊 <?php echo esc_html(sprintf(__('Maximum file size: %s MB', 'simple-document-downloader'), $max_mb)); ?></p>
                            <p>🛡️ <?php echo esc_html__('Files stored outside WordPress installation', 'simple-document-downloader'); ?></p>
                            <p>📂 <?php echo esc_html__('Folder:', 'simple-document-downloader'); ?> <code class="bg-blue-100 px-2 py-0.5 rounded text-xs"><?php echo esc_html(DOCS_ABS_PATH); ?></code></p>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Stats Cards -->
            <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-6">
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600"><?php echo esc_html__('Total Files', 'simple-document-downloader'); ?></p>
                            <p class="text-2xl font-bold text-gray-900 mt-1"><?php echo count($files); ?></p>
                        </div>
                        <div class="text-4xl">📄</div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600"><?php echo esc_html__('Storage', 'simple-document-downloader'); ?></p>
                            <p class="text-2xl font-bold text-gray-900 mt-1">
                                <?php 
                                $total_size = 0;
                                foreach ($files as $f) {
                                    $total_size += @filesize(DOCS_ABS_PATH . '/' . $f);
                                }
                                echo $total_size >= 1048576 ? round($total_size / 1048576, 1) . ' MB' : round($total_size / 1024) . ' KB';
                                ?>
                            </p>
                        </div>
                        <div class="text-4xl">💾</div>
                    </div>
                </div>
                
                <div class="bg-white rounded-lg shadow-sm border border-gray-200 p-6">
                    <div class="flex items-center justify-between">
                        <div>
                            <p class="text-sm font-medium text-gray-600"><?php echo esc_html__('Max Size', 'simple-document-downloader'); ?></p>
                            <p class="text-2xl font-bold text-gray-900 mt-1"><?php echo $max_mb; ?> MB</p>
                        </div>
                        <div class="text-4xl">⚡</div>
                    </div>
                </div>
            </div>

            <!-- Tabs -->
            <div class="bg-white rounded-lg shadow-sm border border-gray-200 overflow-hidden">
                <div class="border-b border-gray-200">
                    <nav class="flex -mb-px">
                        <a href="?page=manage_documents&tab=upload" 
                           class="<?php echo $active_tab === 'upload' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                                  group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm transition-colors">
                            <span class="mr-2">📤</span>
                            <?php echo esc_html__('Upload New File', 'simple-document-downloader'); ?>
                        </a>
                        <a href="?page=manage_documents&tab=replace" 
                           class="<?php echo $active_tab === 'replace' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                                  group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm transition-colors">
                            <span class="mr-2">🔄</span>
                            <?php echo esc_html__('Replace File', 'simple-document-downloader'); ?>
                        </a>
                        <a href="?page=manage_documents&tab=list" 
                           class="<?php echo $active_tab === 'list' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                                  group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm transition-colors">
                            <span class="mr-2">📋</span>
                            <?php echo esc_html__('Files List', 'simple-document-downloader'); ?>
                        </a>
                        <a href="?page=manage_documents&tab=shortcodes" 
                           class="<?php echo $active_tab === 'shortcodes' ? 'border-blue-500 text-blue-600' : 'border-transparent text-gray-500 hover:text-gray-700 hover:border-gray-300'; ?> 
                                  group inline-flex items-center py-4 px-6 border-b-2 font-medium text-sm transition-colors">
                            <span class="mr-2">📝</span>
                            <?php echo esc_html__('Shortcodes', 'simple-document-downloader'); ?>
                        </a>
                    </nav>
                </div>

                <!-- Tab Content -->
                <div class="p-6">
                    <?php if ($active_tab === 'upload'): ?>
                        <!-- ===== ÚJ FÁJL FELTÖLTÉSE ===== -->
                        <div class="max-w-2xl">
                            <h2 class="text-xl font-semibold text-gray-900 mb-6 flex items-center gap-2">
                                📤 <?php echo esc_html__('Upload New File', 'simple-document-downloader'); ?>
                            </h2>
                            
                            <form method="post" enctype="multipart/form-data" class="space-y-6">
                                <?php wp_nonce_field('docs_manage_nonce', 'docs_manage_nonce_field'); ?>
                                
                                <div class="bg-gray-50 rounded-lg p-6 border-2 border-dashed border-gray-300 hover:border-blue-400 transition-colors">
                                    <label for="new_pdf" class="block text-sm font-medium text-gray-700 mb-2">
                                        📎 <?php echo esc_html__('Select File', 'simple-document-downloader'); ?>
                                    </label>
                                    <input type="file" 
                                           id="new_pdf" 
                                           name="document_pdf" 
                                           accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp" 
                                           required 
                                           class="block w-full text-sm text-gray-500
                                                  file:mr-4 file:py-2 file:px-4
                                                  file:rounded-lg file:border-0
                                                  file:text-sm file:font-semibold
                                                  file:bg-blue-50 file:text-blue-700
                                                  hover:file:bg-blue-100
                                                  file:cursor-pointer cursor-pointer" />
                                    <p class="mt-2 text-xs text-gray-500">
                                        <?php echo esc_html(sprintf(__('Supported: PDF, DOC, DOCX, JPG, PNG, GIF, WebP (max %s MB).', 'simple-document-downloader'), $max_mb)); ?>
                                    </p>
                                </div>

                                <input type="hidden" name="docs_action" value="upload_new" />
                                
                                <div class="flex items-center gap-3">
                                    <button type="submit" 
                                            class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-lg shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                        <span class="mr-2">⬆️</span>
                                        <?php echo esc_html__('Upload', 'simple-document-downloader'); ?>
                                    </button>
                                </div>
                            </form>
                        </div>

                    <?php elseif ($active_tab === 'replace'): ?>
                        <!-- ===== MEGLÉVŐ FÁJL CSERÉJE ===== -->
                        <div class="max-w-2xl">
                            <h2 class="text-xl font-semibold text-gray-900 mb-6 flex items-center gap-2">
                                🔄 <?php echo esc_html__('Replace Existing File', 'simple-document-downloader'); ?>
                            </h2>
                            
                            <?php if (empty($files)): ?>
                                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <span class="text-2xl">⚠️</span>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm text-yellow-700">
                                                <?php echo esc_html__('No files currently in folder. First upload a document using the \'Upload New File\' tab.', 'simple-document-downloader'); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                <form method="post" enctype="multipart/form-data" class="space-y-6">
                                    <?php wp_nonce_field('docs_manage_nonce', 'docs_manage_nonce_field'); ?>
                                    
                                    <div>
                                        <label for="target_file" class="block text-sm font-medium text-gray-700 mb-2">
                                            🎯 <?php echo esc_html__('Target file (to replace)', 'simple-document-downloader'); ?>
                                        </label>
                                        <select id="target_file" 
                                                name="target_file" 
                                                required
                                                class="mt-1 block w-full pl-3 pr-10 py-3 text-base border-gray-300 focus:outline-none focus:ring-blue-500 focus:border-blue-500 rounded-lg shadow-sm">
                                            <?php foreach ($files as $f): 
                                                $filepath = DOCS_ABS_PATH . '/' . $f;
                                                $size = @filesize($filepath);
                                                $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
                                            ?>
                                                <option value="<?php echo esc_attr($f); ?>" <?php selected($f, $focus); ?>>
                                                    <?php echo esc_html($f); ?> (<?php echo $size_text; ?>)
                                                </option>
                                            <?php endforeach; ?>
                                        </select>
                                        <p class="mt-2 text-xs text-gray-500">
                                            <?php echo esc_html__('Original file will be saved as .bak.', 'simple-document-downloader'); ?>
                                        </p>
                                    </div>

                                    <div class="bg-gray-50 rounded-lg p-6 border-2 border-dashed border-gray-300 hover:border-blue-400 transition-colors">
                                        <label for="replace_pdf" class="block text-sm font-medium text-gray-700 mb-2">
                                            📎 <?php echo esc_html__('Upload New File', 'simple-document-downloader'); ?>
                                        </label>
                                        <input type="file" 
                                               id="replace_pdf" 
                                               name="document_pdf" 
                                               accept=".pdf,.doc,.docx,.jpg,.jpeg,.png,.gif,.webp" 
                                               required
                                               class="block w-full text-sm text-gray-500
                                                      file:mr-4 file:py-2 file:px-4
                                                      file:rounded-lg file:border-0
                                                      file:text-sm file:font-semibold
                                                      file:bg-blue-50 file:text-blue-700
                                                      hover:file:bg-blue-100
                                                      file:cursor-pointer cursor-pointer" />
                                        <p class="mt-2 text-xs text-gray-500">
                                            <?php echo esc_html(sprintf(__('Uploaded file will be saved with the selected filename (max %s MB).', 'simple-document-downloader'), $max_mb)); ?>
                                        </p>
                                    </div>

                                    <input type="hidden" name="docs_action" value="replace_existing" />
                                    
                                    <div class="flex items-center gap-3">
                                        <button type="submit" 
                                                class="inline-flex items-center px-6 py-3 border border-transparent text-base font-medium rounded-lg shadow-sm text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                            <span class="mr-2">🔄</span>
                                            <?php echo esc_html__('Execute Replacement', 'simple-document-downloader'); ?>
                                        </button>
                                    </div>
                                </form>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($active_tab === 'list'): ?>
                        <!-- ===== FÁJLOK LISTÁJA ===== -->
                        <div>
                            <h2 class="text-xl font-semibold text-gray-900 mb-6 flex items-center gap-2">
                                📋 <?php echo esc_html__('Uploaded documents and images', 'simple-document-downloader'); ?>
                            </h2>
                            
                            <?php if (empty($files)): ?>
                                <div class="text-center py-12">
                                    <div class="text-6xl mb-4">📭</div>
                                    <p class="text-gray-500 text-lg"><?php echo esc_html__('No files currently in folder.', 'simple-document-downloader'); ?></p>
                                    <a href="?page=manage_documents&tab=upload" 
                                       class="mt-4 inline-flex items-center px-4 py-2 border border-transparent text-sm font-medium rounded-lg text-blue-700 bg-blue-100 hover:bg-blue-200 transition-colors">
                                        <span class="mr-2">📤</span>
                                        <?php echo esc_html__('Upload First File', 'simple-document-downloader'); ?>
                                    </a>
                                </div>
                            <?php else: ?>
                                <div class="overflow-hidden shadow ring-1 ring-black ring-opacity-5 rounded-lg">
                                    <table class="min-w-full divide-y divide-gray-300">
                                        <thead class="bg-gray-50">
                                            <tr>
                                                <th scope="col" class="py-3.5 pl-4 pr-3 text-left text-sm font-semibold text-gray-900">📄 <?php echo esc_html__('Filename', 'simple-document-downloader'); ?></th>
                                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">💾 <?php echo esc_html__('Size', 'simple-document-downloader'); ?></th>
                                                <th scope="col" class="px-3 py-3.5 text-left text-sm font-semibold text-gray-900">📅 <?php echo esc_html__('Modified', 'simple-document-downloader'); ?></th>
                                                <th scope="col" class="px-3 py-3.5 text-right text-sm font-semibold text-gray-900">⚙️ <?php echo esc_html__('Actions', 'simple-document-downloader'); ?></th>
                                            </tr>
                                        </thead>
                                        <tbody class="divide-y divide-gray-200 bg-white">
                                            <?php foreach ($files as $f): 
                                                $filepath = DOCS_ABS_PATH . '/' . $f;
                                                $size = @filesize($filepath);
                                                $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
                                                $modified = date('Y-m-d H:i:s', filemtime($filepath));
                                                
                                                $download_url = add_query_arg('docs_download', rawurlencode($f), home_url('/'));
                                                $replace_url = add_query_arg(array('page' => 'manage_documents', 'tab' => 'replace', 'focus' => rawurlencode($f)), admin_url('tools.php'));
                                                $delete_url = wp_nonce_url(
                                                    add_query_arg(array('page' => 'manage_documents', 'delete_file' => rawurlencode($f)), admin_url('tools.php')),
                                                    'delete_file_' . $f
                                                );
                                            ?>
                                                <tr class="hover:bg-gray-50 transition-colors">
                                                    <td class="whitespace-nowrap py-4 pl-4 pr-3 text-sm">
                                                        <div class="flex items-center">
                                                            <span class="text-2xl mr-3"><?php echo get_file_icon($f); ?></span>
                                                            <div class="font-medium text-gray-900"><?php echo esc_html($f); ?></div>
                                                        </div>
                                                    </td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-medium bg-gray-100 text-gray-800">
                                                            <?php echo esc_html($size_text); ?>
                                                        </span>
                                                    </td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-gray-500">
                                                        <?php echo esc_html($modified); ?>
                                                    </td>
                                                    <td class="whitespace-nowrap px-3 py-4 text-sm text-right space-x-2">
                                                        <a href="<?php echo esc_url($download_url); ?>" 
                                                           target="_blank"
                                                           class="inline-flex items-center px-3 py-1.5 border border-gray-300 shadow-sm text-xs font-medium rounded-md text-gray-700 bg-white hover:bg-gray-50 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                                            <span class="mr-1">👁️</span>
                                                            <?php echo esc_html__('View', 'simple-document-downloader'); ?>
                                                        </a>
                                                        <a href="<?php echo esc_url($replace_url); ?>"
                                                           class="inline-flex items-center px-3 py-1.5 border border-transparent shadow-sm text-xs font-medium rounded-md text-white bg-blue-600 hover:bg-blue-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-blue-500 transition-colors">
                                                            <span class="mr-1">🔄</span>
                                                            <?php echo esc_html__('Replace', 'simple-document-downloader'); ?>
                                                        </a>
                                                        <a href="<?php echo esc_url($delete_url); ?>"
                                                           onclick="return confirm('<?php echo esc_js(sprintf(__('Are you sure you want to delete this file: %s?', 'simple-document-downloader'), $f)); ?>');" 
                                                           class="inline-flex items-center px-3 py-1.5 border border-transparent shadow-sm text-xs font-medium rounded-md text-white bg-red-600 hover:bg-red-700 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-red-500 transition-colors">
                                                            <span class="mr-1">🗑️</span>
                                                            <?php echo esc_html__('Delete', 'simple-document-downloader'); ?>
                                                        </a>
                                                    </td>
                                                </tr>
                                            <?php endforeach; ?>
                                        </tbody>
                                    </table>
                                </div>
                            <?php endif; ?>
                        </div>

                    <?php elseif ($active_tab === 'shortcodes'): ?>
                        <!-- ===== SHORTCODE GENERÁTOR ===== -->
                        <div class="max-w-4xl mx-auto">
                            <h2 class="text-xl font-semibold text-gray-900 mb-6 flex items-center gap-2">
                                📝 <?php echo esc_html__('Shortcode Generator', 'simple-document-downloader'); ?>
                            </h2>
                            
                            <?php if (empty($files)): ?>
                                <div class="bg-yellow-50 border-l-4 border-yellow-400 p-4 rounded-r-lg">
                                    <div class="flex">
                                        <div class="flex-shrink-0">
                                            <span class="text-2xl">⚠️</span>
                                        </div>
                                        <div class="ml-3">
                                            <p class="text-sm text-yellow-700">
                                                <?php echo esc_html__('No files currently in folder. First upload documents.', 'simple-document-downloader'); ?>
                                            </p>
                                        </div>
                                    </div>
                                </div>
                            <?php else: ?>
                                
                                <!-- Shortcode típusok -->
                                <div class="space-y-6">
                                    
                                    <!-- 1. Egyedi fájl -->
                                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                                            <span>📄</span> <?php echo esc_html__('Display Single File', 'simple-document-downloader'); ?>
                                        </h3>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Select file:', 'simple-document-downloader'); ?></label>
                                                <select id="single-file" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                    <option value=""><?php echo esc_html__('-- Select --', 'simple-document-downloader'); ?></option>
                                                    <?php foreach ($files as $f): ?>
                                                        <option value="<?php echo esc_attr($f); ?>"><?php echo esc_html($f); ?></option>
                                                    <?php endforeach; ?>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Style:', 'simple-document-downloader'); ?></label>
                                                <select id="single-style" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="default"><?php echo esc_html__('Default (card)', 'simple-document-downloader'); ?></option>
                                                    <option value="inline"><?php echo esc_html__('Inline (in text)', 'simple-document-downloader'); ?></option>
                                                    <option value="button"><?php echo esc_html__('Button', 'simple-document-downloader'); ?></option>
                                                </select>
                                            </div>
                                        </div>
                                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-sm font-medium text-gray-700"><?php echo esc_html__('Generated shortcode:', 'simple-document-downloader'); ?></span>
                                                <button onclick="copyToClipboard('single-shortcode')" class="text-xs px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                                                    📋 <?php echo esc_html__('Copy', 'simple-document-downloader'); ?>
                                                </button>
                                            </div>
                                            <code id="single-shortcode" class="block bg-gray-800 text-green-400 p-3 rounded font-mono text-sm break-all">
                                                [display_document file="" style="default"]
                                            </code>
                                        </div>
                                    </div>

                                    <!-- 2. Több fájl kiválasztása -->
                                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                                            <span>📚</span> <?php echo esc_html__('Display Multiple Files', 'simple-document-downloader'); ?>
                                        </h3>
                                        <div class="mb-4">
                                            <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Select files:', 'simple-document-downloader'); ?></label>
                                            <div class="grid grid-cols-1 md:grid-cols-2 gap-2 max-h-60 overflow-y-auto border border-gray-200 rounded-lg p-3">
                                                <?php foreach ($files as $f): ?>
                                                    <label class="flex items-center space-x-2 hover:bg-gray-50 p-2 rounded cursor-pointer">
                                                        <input type="checkbox" class="multi-file-checkbox rounded text-blue-600 focus:ring-blue-500" value="<?php echo esc_attr($f); ?>">
                                                        <span class="text-sm text-gray-700"><?php echo get_file_icon($f); ?> <?php echo esc_html($f); ?></span>
                                                    </label>
                                                <?php endforeach; ?>
                                            </div>
                                        </div>
                                        <div class="grid grid-cols-1 md:grid-cols-2 gap-4 mb-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Style:', 'simple-document-downloader'); ?></label>
                                                <select id="multi-style" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="default"><?php echo esc_html__('Default (cards)', 'simple-document-downloader'); ?></option>
                                                    <option value="compact"><?php echo esc_html__('Compact (compact list)', 'simple-document-downloader'); ?></option>
                                                    <option value="grid"><?php echo esc_html__('Grid (card gallery)', 'simple-document-downloader'); ?></option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Limit (0 = all):', 'simple-document-downloader'); ?></label>
                                                <input type="number" id="multi-limit" value="0" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                            </div>
                                        </div>
                                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-sm font-medium text-gray-700"><?php echo esc_html__('Generated shortcode:', 'simple-document-downloader'); ?></span>
                                                <button onclick="copyToClipboard('multi-shortcode')" class="text-xs px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                                                    📋 <?php echo esc_html__('Copy', 'simple-document-downloader'); ?>
                                                </button>
                                            </div>
                                            <code id="multi-shortcode" class="block bg-gray-800 text-green-400 p-3 rounded font-mono text-sm break-all">
                                                [display_documents files="" style="default"]
                                            </code>
                                        </div>
                                    </div>

                                    <!-- 3. Összes fájl -->
                                    <div class="bg-white border border-gray-200 rounded-lg p-6 shadow-sm">
                                        <h3 class="text-lg font-semibold text-gray-900 mb-4 flex items-center gap-2">
                                            <span>🗂️</span> <?php echo esc_html__('Display All Files', 'simple-document-downloader'); ?>
                                        </h3>
                                        <div class="grid grid-cols-1 md:grid-cols-3 gap-4 mb-4">
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Filter by type:', 'simple-document-downloader'); ?></label>
                                                <select id="all-type" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                    <option value=""><?php echo esc_html__('All', 'simple-document-downloader'); ?></option>
                                                    <option value="pdf"><?php echo esc_html__('PDF Only', 'simple-document-downloader'); ?></option>
                                                    <option value="doc"><?php echo esc_html__('DOC Only', 'simple-document-downloader'); ?></option>
                                                    <option value="docx"><?php echo esc_html__('DOCX Only', 'simple-document-downloader'); ?></option>
                                                    <option value="image"><?php echo esc_html__('Images Only', 'simple-document-downloader'); ?></option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Style:', 'simple-document-downloader'); ?></label>
                                                <select id="all-style" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                                    <option value="default"><?php echo esc_html__('Default (cards)', 'simple-document-downloader'); ?></option>
                                                    <option value="compact"><?php echo esc_html__('Compact (compact list)', 'simple-document-downloader'); ?></option>
                                                    <option value="grid"><?php echo esc_html__('Grid (card gallery)', 'simple-document-downloader'); ?></option>
                                                </select>
                                            </div>
                                            <div>
                                                <label class="block text-sm font-medium text-gray-700 mb-2"><?php echo esc_html__('Limit (0 = all):', 'simple-document-downloader'); ?></label>
                                                <input type="number" id="all-limit" value="0" min="0" class="w-full px-3 py-2 border border-gray-300 rounded-lg focus:ring-blue-500 focus:border-blue-500">
                                            </div>
                                        </div>
                                        <div class="bg-gray-50 rounded-lg p-4 border border-gray-200">
                                            <div class="flex items-center justify-between mb-2">
                                                <span class="text-sm font-medium text-gray-700"><?php echo esc_html__('Generated shortcode:', 'simple-document-downloader'); ?></span>
                                                <button onclick="copyToClipboard('all-shortcode')" class="text-xs px-3 py-1 bg-blue-600 text-white rounded hover:bg-blue-700 transition-colors">
                                                    📋 <?php echo esc_html__('Copy', 'simple-document-downloader'); ?>
                                                </button>
                                            </div>
                                            <code id="all-shortcode" class="block bg-gray-800 text-green-400 p-3 rounded font-mono text-sm break-all">
                                                [display_documents style="default"]
                                            </code>
                                        </div>
                                    </div>

                                    <!-- Használati útmutató -->
                                    <div class="bg-blue-50 border-l-4 border-blue-500 p-4 rounded-r-lg">
                                        <div class="flex">
                                            <div class="flex-shrink-0">
                                                <span class="text-2xl">💡</span>
                                            </div>
                                            <div class="ml-3">
                                                <h3 class="text-sm font-medium text-blue-800"><?php echo esc_html__('Usage:', 'simple-document-downloader'); ?></h3>
                                                <div class="mt-2 text-sm text-blue-700">
                                                    <p><?php echo esc_html__('1. Select file(s) and configure display', 'simple-document-downloader'); ?></p>
                                                    <p><?php echo esc_html__('2. Copy the generated shortcode', 'simple-document-downloader'); ?></p>
                                                    <p><?php echo esc_html__('3. Paste into any WordPress page or post', 'simple-document-downloader'); ?></p>
                                                </div>
                                            </div>
                                        </div>
                                    </div>

                                </div>

                                <!-- JavaScript a shortcode generáláshoz -->
                                <script>
                                // Egyedi fájl shortcode generálás
                                document.getElementById('single-file')?.addEventListener('change', updateSingleShortcode);
                                document.getElementById('single-style')?.addEventListener('change', updateSingleShortcode);
                                
                                function updateSingleShortcode() {
                                    const file = document.getElementById('single-file').value;
                                    const style = document.getElementById('single-style').value;
                                    const shortcode = file 
                                        ? `[display_document file="${file}" style="${style}"]`
                                        : '[display_document file="" style="default"]';
                                    document.getElementById('single-shortcode').textContent = shortcode;
                                }

                                // Több fájl shortcode generálás
                                document.querySelectorAll('.multi-file-checkbox').forEach(cb => {
                                    cb.addEventListener('change', updateMultiShortcode);
                                });
                                document.getElementById('multi-style')?.addEventListener('change', updateMultiShortcode);
                                document.getElementById('multi-limit')?.addEventListener('input', updateMultiShortcode);
                                
                                function updateMultiShortcode() {
                                    const checked = Array.from(document.querySelectorAll('.multi-file-checkbox:checked'))
                                        .map(cb => cb.value);
                                    const style = document.getElementById('multi-style').value;
                                    const limit = document.getElementById('multi-limit').value;
                                    
                                    let shortcode = '[display_documents';
                                    if (checked.length > 0) {
                                        shortcode += ` files="${checked.join(', ')}"`;
                                    }
                                    shortcode += ` style="${style}"`;
                                    if (limit && limit != '0') {
                                        shortcode += ` limit="${limit}"`;
                                    }
                                    shortcode += ']';
                                    
                                    document.getElementById('multi-shortcode').textContent = shortcode;
                                }

                                // Összes fájl shortcode generálás
                                document.getElementById('all-type')?.addEventListener('change', updateAllShortcode);
                                document.getElementById('all-style')?.addEventListener('change', updateAllShortcode);
                                document.getElementById('all-limit')?.addEventListener('input', updateAllShortcode);
                                
                                function updateAllShortcode() {
                                    const type = document.getElementById('all-type').value;
                                    const style = document.getElementById('all-style').value;
                                    const limit = document.getElementById('all-limit').value;
                                    
                                    let shortcode = '[display_documents';
                                    if (type) {
                                        shortcode += ` type="${type}"`;
                                    }
                                    shortcode += ` style="${style}"`;
                                    if (limit && limit != '0') {
                                        shortcode += ` limit="${limit}"`;
                                    }
                                    shortcode += ']';
                                    
                                    document.getElementById('all-shortcode').textContent = shortcode;
                                }

                                // Vágólapra másolás
                                function copyToClipboard(elementId) {
                                    const text = document.getElementById(elementId).textContent;
                                    navigator.clipboard.writeText(text).then(() => {
                                        // Sikeres másolás feedback
                                        const btn = event.target;
                                        const originalText = btn.innerHTML;
                                        btn.innerHTML = '✅ <?php echo esc_js(__('Copied!', 'simple-document-downloader')); ?>';
                                        btn.classList.remove('bg-blue-600', 'hover:bg-blue-700');
                                        btn.classList.add('bg-green-600');
                                        setTimeout(() => {
                                            btn.innerHTML = originalText;
                                            btn.classList.remove('bg-green-600');
                                            btn.classList.add('bg-blue-600', 'hover:bg-blue-700');
                                        }, 2000);
                                    });
                                }
                                </script>
                            <?php endif; ?>
                        </div>
                    <?php endif; ?>
                </div>
            </div>

            <!-- Footer info -->
            <div class="mt-6 text-center text-xs text-gray-500">
                <?php echo esc_html__('File Management • Outside WordPress folder • v2.1 • Delete • Shortcode generator', 'simple-document-downloader'); ?>
            </div>
        </div>
    </div>
    <?php
}
