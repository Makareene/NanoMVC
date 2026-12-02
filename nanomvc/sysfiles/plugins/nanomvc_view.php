<?php

/**
 * Name:       NanoMVC
 * About:      A modernized fork of TinyMVC (PHP 8.3+ compatible)
 * Copyright:  (C) 2007-2008 Monte Ohrt, All rights reserved. | Modifications (C) 2025, Nipaa
 * Author:     Monte Ohrt, Nipaa (modifications)
 * License:    LGPL v2.1 or later (see LICENSE file)
 */

// ------------------------------------------------------------------------

/**
 * NanoMVC_View
 *
 * @package    NanoMVC
 * @author     Monte Ohrt, Nipaa (modifications)
 */
class NanoMVC_View {
  /** Variables shared by all views rendered by this instance. */
  protected array $view_vars = [];

  /** Variables passed to the current view before extraction. */
  protected ?array $cur_vars = null;

  /** Path of the view currently being rendered, or false if none is active. */
  protected string|bool $filepath = false;

  /**
   * Class constructor
   *
   * @access public
   */
  public function __construct() {}

  /**
   * assign
   *
   * assign view variables
   *
   * @access public
   * @param  string|int|array|object $key variable key or collection of values
   * @param  mixed $value value for a single variable
   */    
  public function assign(mixed $key, mixed $value = null): void {
    if (is_string($key) || is_int($key)) {
      $this->_check_reserved_view_var($key);
      $this->view_vars[$key] = $value;
      return;
    }

    if (!is_array($key) && !is_object($key))
      throw new InvalidArgumentException('View assignment expects a string or integer key, an array, or an object.', 500);

    foreach ($key as $k => $v) {
      $this->_check_reserved_view_var($k);
      if (is_int($k))
        $this->view_vars[] = $v;
      else
        $this->view_vars[$k] = $v;
    }
  }

  /** Check a variable key or a view data array for the reserved name. */
  protected function _check_reserved_view_var(mixed $key): void {
    if ($key === 'this' || (is_array($key) && array_key_exists('this', $key)))
      throw new InvalidArgumentException('View variable "this" is reserved.', 500);
  }

  /**
   * display
   *
   * display a view file
   *
   * @access public
   * @param  string $view_name the name of the view file
   * @param  array|null $view_vars variables for this view
   * @return void
   */    
  public function display(string $view_name, ?array $view_vars = null): void {
    $this->_display($view_name, $view_vars);
  }  

  /**
   * fetch
   *
   * return the contents of a view file
   *
   * @access public
   * @param  string $filename
   * @param  array|null $view_vars
   * @return string contents of view
   */    
  public function fetch(string $filename, ?array $view_vars = null): string {
    $buffer_level = ob_get_level();
    $fetch_level = $buffer_level + 1;
    ob_start();

    try {
      $this->display($filename, $view_vars);

      while (ob_get_level() > $fetch_level) {
        if (!(ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE) || !ob_end_flush())
          throw new RuntimeException("Unable to close a nested output buffer in view '{$filename}'.", 500);
      }

      if (ob_get_level() < $fetch_level)
        throw new RuntimeException("View '{$filename}' closed the output buffer opened by fetch().", 500);

      return ob_get_clean();
    } catch (Throwable $e) {
      while (($current_level = ob_get_level()) > $buffer_level) {
        if (!(ob_get_status()['flags'] & PHP_OUTPUT_HANDLER_REMOVABLE))
          break;

        try {
          ob_end_clean();
        } catch (Throwable) {
          // Keep the original error if an output handler throws during cleanup.
        }

        if (ob_get_level() >= $current_level)
          break;
      }

      throw $e;
    }
  }

  /**
   * sysview
   *
   * internal: display a view file for some system parts
   *
   * @access public
   * @param  string $view_name
   * @param  array|null $view_vars
   * @return void
   */    
  public function sysview(string $view_name, ?array $view_vars = null): void {
    $this->_display($view_name, $view_vars);
  }

  /**
   * Find and render a view, preserving the path of any enclosing view.
   *
   * @access protected
   * @param string $view_name view name without suffix or extension
   * @param array|null $view_vars variables for this view
   * @return void
   */
  protected function _display(string $view_name, ?array $view_vars = null): void {
    $previous_filepath = $this->filepath;

    try {
      $this->filepath = nmvc::instance()->findView($view_name);
      $this->_view($view_name, $view_vars);
    } finally {
      $this->filepath = $previous_filepath;
    }
  }

  /**
   * _view
   *
   * internal: display a view file
   *
   * @access protected
   * @param string $view_name view name without suffix or extension
   * @param array|null $view_vars
   * @return void
   */
  protected function _view(string $view_name, ?array $view_vars = null): void {
    if (!$this->filepath)
      throw new Exception("View '{$view_name}' was not found.", 500);

    $this->_check_reserved_view_var($view_vars);
    $this->cur_vars = $view_vars;
    unset($view_name, $view_vars);

    try {
      extract($this->view_vars);
      if ($this->cur_vars)
        extract($this->cur_vars);
    } finally {
      $this->cur_vars = null;
    }

    try {
      include $this->filepath;
    } catch (Throwable $e) {
      throw new Exception("Trying to include view '{$this->filepath}': " . $e->getMessage(), 500);
    }
  }

}

?>
