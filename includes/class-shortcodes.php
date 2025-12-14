<?php
/**
 * Shortcode-ok osztály
 * 
 * Simple Document Downloader - Shortcode kezelés
 * 
 * @package Simple_Document_Downloader
 * @version 2.0
 */

// Közvetlen hozzáférés tiltása
if ( ! defined( 'ABSPATH' ) ) {
    exit;
}

class SDM_Shortcodes {
    
    /**
     * Konstruktor - shortcode-ok regisztrálása
     */
    public function __construct() {
        add_shortcode( 'list_documents', array( $this, 'list_documents' ) );
        add_shortcode( 'display_document', array( $this, 'display_document' ) );
        add_shortcode( 'display_documents', array( $this, 'display_documents' ) );
    }
    
    /**
     * [list_documents] - Egyszerű lista nézet
     * 
     * @return string HTML kimenet
     */
    public function list_documents() {
        $path = DOCS_ABS_PATH;
        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        $output = '<ul class="document-list">';

        if ( is_dir( $path ) ) {
            $files = array_diff(scandir($path), array('.', '..', '.htaccess', 'index.php'));
            $has_files = false;

            foreach ( $files as $file ) {
                // Kiterjesztés ellenőrzése
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                
                // Kihagyjuk a .bak fájlokat és rejtett fájlokat
                if ( in_array($ext, $allowed_extensions) && strpos($file, '.') !== 0 && !preg_match('/\.bak$/i', $file) ) {
                    $has_files = true;
                    $filepath = $path . '/' . $file;
                    
                    // Biztonságos letöltési URL generálása
                    $url = add_query_arg('docs_download', rawurlencode($file), home_url('/'));
                    $size = @filesize( $filepath );

                    // Méret emberbarát formátumban
                    if ($size >= 1048576) {
                        $size_text = round($size / 1048576, 1) . ' MB';
                    } else {
                        $size_text = round($size / 1024) . ' KB';
                    }

                    $icon = get_file_icon($file);

                    $output .= '<li>
                        <span class="file-icon">' . $icon . '</span>
                        <a href="' . esc_url($url) . '" target="_blank" rel="noopener">
                            ' . esc_html($file) . '
                        </a> (' . esc_html($size_text) . ')';

                    // Ha van jogosultsága, kap gyors linket az admin cseréhez
                    if ( current_user_can('upload_files') ) {
                        $admin_url = add_query_arg(
                            array(
                                'page'  => 'manage_documents',
                                'tab'   => 'replace',
                                'focus' => rawurlencode($file),
                            ),
                            admin_url('tools.php')
                        );
                        $output .= ' — <a href="'.esc_url($admin_url).'">' . esc_html__('replace in admin', 'simple-document-downloader') . '</a>';
                    }

                    $output .= '</li>';
                }
            }

            if (!$has_files) {
                $output .= '<li>' . esc_html__('No documents available.', 'simple-document-downloader') . '</li>';
            }
        } else {
            $output .= '<li>' . esc_html__('No documents available.', 'simple-document-downloader') . '</li>';
        }

        $output .= '</ul>';

        return $output;
    }
    
    /**
     * [display_document] - Egyedi fájl megjelenítése
     * 
     * @param array $atts Shortcode paraméterek
     * @return string HTML kimenet
     */
    public function display_document( $atts ) {
        $atts = shortcode_atts(array(
            'file' => '',
            'style' => 'default', // default, inline, button
        ), $atts);
        
        if (empty($atts['file'])) {
            return '<p style="color: red;">' . esc_html__('Error: No filename specified. Usage: [display_document file="example.pdf"]', 'simple-document-downloader') . '</p>';
        }
        
        $file = basename($atts['file']);
        $filepath = DOCS_ABS_PATH . '/' . $file;
        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
        
        // Ellenőrzések
        if (!in_array($ext, $allowed_extensions)) {
            return '<p style="color: red;">' . esc_html__('Error: File type not supported.', 'simple-document-downloader') . '</p>';
        }
        
        if (!file_exists($filepath)) {
            return '<p style="color: red;">' . esc_html__('Error: File not found.', 'simple-document-downloader') . '</p>';
        }
        
        // Fájl info
        $url = add_query_arg('docs_download', rawurlencode($file), home_url('/'));
        $size = @filesize($filepath);
        $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
        $icon = get_file_icon($file);
        
        // Stílus szerinti kimenet
        $output = '';
        
        switch ($atts['style']) {
            case 'button':
                $output = '<div class="document-download-button" style="margin: 10px 0;">
                    <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                       style="display: inline-flex; align-items: center; gap: 8px; padding: 12px 20px; 
                              background: #2563eb; color: white; text-decoration: none; border-radius: 6px; 
                              font-weight: 500; transition: background 0.2s;"
                       onmouseover="this.style.background=\'#1d4ed8\'" 
                       onmouseout="this.style.background=\'#2563eb\'">
                        <span style="font-size: 20px;">' . $icon . '</span>
                        <span>' . esc_html($file) . '</span>
                        <span style="font-size: 12px; opacity: 0.9;">(' . esc_html($size_text) . ')</span>
                        <span style="font-size: 18px;">⬇️</span>
                    </a>
                </div>';
                break;
                
            case 'inline':
                $output = '<span class="document-download-inline">
                    <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                       style="color: #2563eb; text-decoration: none; font-weight: 500;"
                       onmouseover="this.style.textDecoration=\'underline\'" 
                       onmouseout="this.style.textDecoration=\'none\'">
                        ' . $icon . ' ' . esc_html($file) . ' - ' . strtoupper($ext) . ' (' . esc_html($size_text) . ') ⬇️
                    </a>
                </span>';
                break;
                
            default: // default style
                $output = '<div class="document-download-item" style="margin: 8px 0; padding: 12px; 
                                                                       background: #f9fafb; border-left: 4px solid #2563eb; 
                                                                       border-radius: 4px;">
                    <div style="display: flex; align-items: center; gap: 12px;">
                        <span style="font-size: 28px;">' . $icon . '</span>
                        <div style="flex: 1;">
                            <div style="font-weight: 600; color: #1f2937;">' . esc_html($file) . '</div>
                            <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">
                                ' . strtoupper($ext) . ' • ' . esc_html($size_text) . '
                            </div>
                        </div>
                        <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                           style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; 
                                  text-decoration: none; font-size: 14px; font-weight: 500; 
                                  display: inline-flex; align-items: center; gap: 6px; transition: background 0.2s;"
                           onmouseover="this.style.background=\'#1d4ed8\'" 
                           onmouseout="this.style.background=\'#2563eb\'">
                            <span>' . esc_html__('Download', 'simple-document-downloader') . '</span>
                            <span style="font-size: 16px;">⬇️</span>
                        </a>
                    </div>
                </div>';
                break;
        }
        
        return $output;
    }
    
    /**
     * [display_documents] - Csoportos/szűrt fájlok megjelenítése
     * 
     * @param array $atts Shortcode paraméterek
     * @return string HTML kimenet
     */
    public function display_documents( $atts ) {
        $atts = shortcode_atts(array(
            'type' => '',          // pdf, doc, docx, image, all
            'files' => '',         // konkrét fájlnevek vesszővel elválasztva
            'limit' => 0,          // max hány fájl (0 = összes)
            'style' => 'default',  // default, compact, grid
        ), $atts);
        
        $path = DOCS_ABS_PATH;
        $allowed_extensions = array_keys(DOCS_ALLOWED_MIMES);
        $files_to_display = array();
        
        // Fájlok összegyűjtése
        if (!empty($atts['files'])) {
            // Konkrét fájlok megjelenítése
            $file_list = array_map('trim', explode(',', $atts['files']));
            foreach ($file_list as $file) {
                $file = basename($file);
                $filepath = $path . '/' . $file;
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                
                if (in_array($ext, $allowed_extensions) && file_exists($filepath)) {
                    $files_to_display[] = $file;
                }
            }
        } else {
            // Típus szerinti szűrés
            if (!is_dir($path)) {
                return '<p>' . esc_html__('No documents available.', 'simple-document-downloader') . '</p>';
            }
            
            $all_files = array_diff(scandir($path), array('.', '..', '.htaccess', 'index.php'));
            
            foreach ($all_files as $file) {
                $ext = strtolower(pathinfo($file, PATHINFO_EXTENSION));
                
                if (!in_array($ext, $allowed_extensions) || preg_match('/\.bak$/i', $file)) {
                    continue;
                }
                
                // Típus szűrés
                if (!empty($atts['type']) && $atts['type'] !== 'all') {
                    if ($atts['type'] === 'image') {
                        if (!in_array($ext, array('jpg', 'jpeg', 'png', 'gif', 'webp'))) {
                            continue;
                        }
                    } elseif ($atts['type'] !== $ext) {
                        continue;
                    }
                }
                
                $files_to_display[] = $file;
            }
        }
        
        // Limit alkalmazása
        if ($atts['limit'] > 0) {
            $files_to_display = array_slice($files_to_display, 0, $atts['limit']);
        }
        
        if (empty($files_to_display)) {
            return '<p>' . esc_html__('No documents to display.', 'simple-document-downloader') . '</p>';
        }
        
        // Kimenet generálása stílus szerint
        return $this->render_documents_style( $files_to_display, $atts['style'], $path );
    }
    
    /**
     * Dokumentumok renderelése stílus szerint
     * 
     * @param array $files Fájlok listája
     * @param string $style Stílus
     * @param string $path Fájlok elérési útja
     * @return string HTML kimenet
     */
    private function render_documents_style( $files, $style, $path ) {
        $output = '';
        
        switch ($style) {
            case 'grid':
                $output = $this->render_grid_style( $files, $path );
                break;
                
            case 'compact':
                $output = $this->render_compact_style( $files, $path );
                break;
                
            default:
                $output = $this->render_default_style( $files, $path );
                break;
        }
        
        return $output;
    }
    
    /**
     * Grid stílus renderelése
     */
    private function render_grid_style( $files, $path ) {
        $output = '<div class="documents-grid" style="display: grid; grid-template-columns: repeat(auto-fill, minmax(250px, 1fr)); gap: 16px; margin: 20px 0;">';
        
        foreach ($files as $file) {
            $filepath = $path . '/' . $file;
            $url = add_query_arg('docs_download', rawurlencode($file), home_url('/'));
            $size = @filesize($filepath);
            $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
            $icon = get_file_icon($file);
            $ext = strtoupper(pathinfo($file, PATHINFO_EXTENSION));
            
            $output .= '<div style="background: white; border: 1px solid #e5e7eb; border-radius: 8px; padding: 16px; text-align: center; transition: box-shadow 0.2s;"
                             onmouseover="this.style.boxShadow=\'0 4px 6px -1px rgba(0,0,0,0.1)\'" 
                             onmouseout="this.style.boxShadow=\'none\'">
                <div style="font-size: 48px; margin-bottom: 12px;">' . $icon . '</div>
                <div style="font-weight: 600; color: #1f2937; margin-bottom: 4px; word-break: break-word;">' . esc_html($file) . '</div>
                <div style="font-size: 12px; color: #6b7280; margin-bottom: 12px;">' . $ext . ' • ' . esc_html($size_text) . '</div>
                <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                   style="display: inline-flex; align-items: center; gap: 6px; background: #2563eb; color: white; 
                          padding: 8px 16px; border-radius: 6px; text-decoration: none; font-size: 13px; 
                          font-weight: 500; transition: background 0.2s;"
                   onmouseover="this.style.background=\'#1d4ed8\'" 
                   onmouseout="this.style.background=\'#2563eb\'">
                    ' . esc_html__('Download', 'simple-document-downloader') . ' ⬇️
                </a>
            </div>';
        }
        
        $output .= '</div>';
        return $output;
    }
    
    /**
     * Compact stílus renderelése
     */
    private function render_compact_style( $files, $path ) {
        $output = '<div class="documents-compact" style="margin: 15px 0;">';
        
        foreach ($files as $file) {
            $filepath = $path . '/' . $file;
            $url = add_query_arg('docs_download', rawurlencode($file), home_url('/'));
            $size = @filesize($filepath);
            $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
            $icon = get_file_icon($file);
            $ext = strtoupper(pathinfo($file, PATHINFO_EXTENSION));
            
            $output .= '<div style="display: flex; align-items: center; gap: 10px; padding: 8px 0; border-bottom: 1px solid #f3f4f6;">
                <span style="font-size: 20px;">' . $icon . '</span>
                <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                   style="flex: 1; color: #2563eb; text-decoration: none; font-weight: 500;"
                   onmouseover="this.style.textDecoration=\'underline\'" 
                   onmouseout="this.style.textDecoration=\'none\'">
                    ' . esc_html($file) . '
                </a>
                <span style="font-size: 12px; color: #6b7280;">' . $ext . ' (' . esc_html($size_text) . ')</span>
                <span style="font-size: 18px;">⬇️</span>
            </div>';
        }
        
        $output .= '</div>';
        return $output;
    }
    
    /**
     * Default stílus renderelése
     */
    private function render_default_style( $files, $path ) {
        $output = '<div class="documents-list" style="margin: 15px 0;">';
        
        foreach ($files as $file) {
            $filepath = $path . '/' . $file;
            $url = add_query_arg('docs_download', rawurlencode($file), home_url('/'));
            $size = @filesize($filepath);
            $size_text = $size >= 1048576 ? round($size / 1048576, 1) . ' MB' : round($size / 1024) . ' KB';
            $icon = get_file_icon($file);
            $ext = strtoupper(pathinfo($file, PATHINFO_EXTENSION));
            
            $output .= '<div style="margin: 8px 0; padding: 12px; background: #f9fafb; 
                                    border-left: 4px solid #2563eb; border-radius: 4px;">
                <div style="display: flex; align-items: center; gap: 12px;">
                    <span style="font-size: 28px;">' . $icon . '</span>
                    <div style="flex: 1;">
                        <div style="font-weight: 600; color: #1f2937;">' . esc_html($file) . '</div>
                        <div style="font-size: 13px; color: #6b7280; margin-top: 2px;">
                            ' . $ext . ' • ' . esc_html($size_text) . '
                        </div>
                    </div>
                    <a href="' . esc_url($url) . '" target="_blank" rel="noopener" 
                       style="background: #2563eb; color: white; padding: 8px 16px; border-radius: 6px; 
                              text-decoration: none; font-size: 14px; font-weight: 500; 
                              display: inline-flex; align-items: center; gap: 6px; transition: background 0.2s;"
                       onmouseover="this.style.background=\'#1d4ed8\'" 
                       onmouseout="this.style.background=\'#2563eb\'">
                        ' . esc_html__('Download', 'simple-document-downloader') . ' ⬇️
                    </a>
                </div>
            </div>';
        }
        
        $output .= '</div>';
        return $output;
    }
}

// Inicializálás
new SDM_Shortcodes();
