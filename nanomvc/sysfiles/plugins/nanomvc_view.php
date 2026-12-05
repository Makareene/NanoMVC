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

  /** Path of the view currently being rendered, or false if none is active. */
  protected string|bool $filepath = false;

  /** Cached template renderer, built once on first use (see view_renderer()). */
  protected static ?Closure $view_renderer = null;

  /**
   * Class constructor
   *
   * @access public
   */
  public function __construct() {}

  /**
   * Build the isolated template renderer.
   *
   * The include must not run inside an object method: PHP would bind $this
   * and the whole class scope into the included file. A static closure has
   * no $this, and Closure::bind(..., null, null) also drops the class scope.
   * Arguments are read on the spot via func_get_arg()/func_get_args() and
   * are never stored in local variables, so neither the extracts nor the
   * template can clobber them and no service variables remain visible inside
   * the template: it sees only the extracted view variables plus the standard
   * PHP scope.
   *
   * @access protected
   * @return Closure
   */
  protected static function view_renderer(): Closure {
    if (self::$view_renderer === null) {
      $renderer = static function (): void {
        if (!is_string(func_get_args()[0] ?? null) || func_get_arg(0) === '')
          throw new Exception('View path must be a non-empty string.', 500);
        extract(func_get_args()[1] ?? []);   // shared vars first
        extract(func_get_args()[2] ?? []);   // local vars second, they win
        include (func_get_arg(0));
      };
      // Unbind the class scope so templates cannot reach private members of NanoMVC_View.
      self::$view_renderer = Closure::bind($renderer, null, null);
    }
    return self::$view_renderer;
  }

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
   * internal: display a view file in an isolated scope (see view_renderer())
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

    try {
      (self::view_renderer())($this->filepath, $this->view_vars, $view_vars ?? []);
    } catch (Throwable $e) {
      throw new Exception("Trying to include view '{$this->filepath}': " . $e->getMessage(), 500, $e);
    }
  }

}

?>
