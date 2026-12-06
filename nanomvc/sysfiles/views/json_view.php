<?php

$result = [ 'err_type' => $err_kind
           ,'err_code' => $code
           ,'err_name' => $code_val
          ];

if ($show_error) {
  $result += [ 'err_class' => $type
              ,'err_msg'   => $message
              ,'err_file'  => $file
              ,'err_line'  => $line
             ];

  if (!empty($prev_errors)) $result['err_prev']  = $prev_errors;
  if (!empty($trace))       $result['err_trace'] = $trace;
}

echo json_encode( $result
                 ,JSON_UNESCAPED_UNICODE | JSON_THROW_ON_ERROR
                );

?>
