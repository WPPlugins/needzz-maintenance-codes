<?php
/**
 * ViewRenderer Helper Class
 * Handles rendering of views and partials for MVC architecture
 */

if (!defined('ABSPATH')) exit;

class BFCodes_View_Renderer {
    
    /**
     * Render a view file
     * 
     * @param string $view View name (e.g., 'admin/maintenance')
     * @param array $data Data to pass to the view
     * @return void
     */
    public static function render($view, $data = []) {
        $file = BFCODES_PATH . 'views/' . $view . '.php';
        
        if (!file_exists($file)) {
            return;
        }
        
        // Extract data to make variables available in view
        extract($data);
        
        include $file;
    }
    
    /**
     * Render a partial file
     * 
     * @param string $partial Partial name (e.g., 'form-input')
     * @param array $data Data to pass to the partial
     * @return void
     */
    public static function partial($partial, $data = []) {
        $file = BFCODES_PATH . 'views/partials/' . $partial . '.php';
        
        if (!file_exists($file)) {
            return;
        }
        
        // Extract data to make variables available in partial
        extract($data);
        
        include $file;
    }
}
